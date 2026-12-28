<?php
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use PayBySquare\Base32Hex;
use PayBySquare\Lzma\Lzma1Encoder;
use PayBySquare\Payment;

function variableSymbol(int $id): string {
    return sprintf('27%03d',$id);
}

function paymentIban(): string {
    global $config;
    $iban=strtoupper(preg_replace('/\s+/','',$config['iban']??''));
    if(!preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{10,30}$/D',$iban))return '';
    if(str_starts_with($iban,'SK')&&!preg_match('/^SK[0-9]{22}$/D',$iban))return '';
    $mod=0;
    foreach(str_split(substr($iban,4).substr($iban,0,4)) as $char){
        $n=ord($char);
        $mod=($n>=65 ? $mod*100+$n-55 : $mod*10+$n-48)%97;
    }
    return $mod===1?$iban:'';
}

function paymentPayload(array $order): string {
    global $config;
    $payment=new Payment(
        amount:$order['total']/100,
        iban:paymentIban(),
        beneficiaryName:$config['beneficiary'],
        variableSymbol:variableSymbol($order['id']),
        note:'Stredoslovenský Geovíkend 2027'
    );
    // PAY 1.2.0: the library defaults to today's date. Leave field 5 empty
    // so the bank can execute immediately even when scanning an older PDF.
    $fields=explode("\t",$payment->toDataString());
    $fields[5]='';
    $data=implode("\t",$fields);
    $checked=pack('V',crc32($data)).$data;
    return Base32Hex::encode(pack('vv',0,strlen($checked)).Lzma1Encoder::compress($checked));
}

function paymentPng(string $payload): string {
    $matrix=Encoder::encode($payload,ErrorCorrectionLevel::L())->getMatrix();
    $modules=$matrix->getWidth();
    // Official SBA bottom frame, 512 x 600 RGB. Use integer module sizes
    // and reserve at least four white modules inside the blue border.
    $rgb=gzdecode(file_get_contents(__DIR__.'/pay-frame.rgb.gz'));
    if(strlen($rgb)!==512*600*3)throw new RuntimeException('Invalid payment frame');
    $scale=intdiv(488,$modules+8);
    $offset=intdiv(512-$modules*$scale,2);
    $pixels='';
    $stride=512*3;
    for($y=0;$y<600;$y++){
        $line=substr($rgb,$y*$stride,$stride);
        if($y>=$offset&&$y<$offset+$modules*$scale){
            if(($y-$offset)%$scale===0){
                $row='';
                for($x=0;$x<$modules;$x++){
                    $black=$matrix->get($x,intdiv($y-$offset,$scale));
                    $row.=str_repeat($black?"\x00":"\xff",3*$scale);
                }
            }
            $line=substr_replace($line,$row,$offset*3,strlen($row));
        }
        $pixels.="\0".$line;
    }
    return rgbPng(512,600,$pixels);
}

function rgbPng(int $width,int $height,string $pixels): string {
    // A non-interlaced RGB PNG avoids a GD or Imagick hosting requirement.
    $chunk=static fn($type,$bytes)=>pack('N',strlen($bytes)).$type.$bytes.pack('N',crc32($type.$bytes));
    return "\x89PNG\r\n\x1a\n".$chunk('IHDR',pack('NNCCCCC',$width,$height,8,2,0,0,0))
        .$chunk('IDAT',gzcompress($pixels)).$chunk('IEND','');
}

function paymentQr(array $order): ?string {
    global $config;
    if($order['paid']||$order['cancelled']||!paymentIban()||!trim($config['beneficiary']??''))return null;
    if(!is_file(__DIR__.'/vendor/autoload.php')||!is_readable(__DIR__.'/pay-frame.rgb.gz'))return null;
    try{
        require_once __DIR__.'/vendor/autoload.php';
        return paymentPng(paymentPayload($order));
    }catch(Throwable $e){
        error_log('Payment QR unavailable for order '.$order['id'].' '.get_class($e));
        return null;
    }
}

function paymentImage(string $src): string {
    return '<p><img width="256" height="300" style="max-width:100%;height:auto" src="'.$src.'" alt="PAY by square"></p>';
}
