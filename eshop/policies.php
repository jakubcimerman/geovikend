<?php
function publicEmail(){
    global $config;
    return trim($config['contact_email']??'');
}
function productInfo($sku){
    global $config,$lang;
    $info=$config['products'][$sku]??[];
    return ($info[$lang]??$info['sk']??'').' '.($info['manufacturer']??'');
}
function policySetting($key,$fallback){
    global $config,$lang;
    $value=$config[$key]??'';
    if(is_array($value))$value=$value[$lang]??$value['sk']??'';
    return trim($value)?:$fallback;
}
function policies(){
    global $config,$lang;
    $missing=[
        'sk'=>['Miesto a čas výdaja','Lehoty uchovávania a príjemcovia','Orgán dohľadu a sídlo','Adresa e-shopu'],
        'en'=>['Pickup point and time','Retention periods and recipients','Authority and address','Shop URL'],
        'cs'=>['Místo a čas výdeje','Doby uchování a příjemci','Dozorový orgán a sídlo','Adresa obchodu'],
        'de'=>['Abholort und Zeit','Speicherfristen und Empfänger','Behörde und Anschrift','Shop-Adresse'],
        'pl'=>['Miejsce i godzina odbioru','Okresy przechowywania i odbiorcy','Organ i adres','Adres sklepu'],
        'hu'=>['Átvétel helye és ideje','Megőrzési idők és címzettek','Hatóság és cím','Webáruház címe'],
    ][$lang];
    $seller=trim($config['seller'])?:'[Doplniť obchodné meno, sídlo, IČO, IČ DPH a zápis v registri]';
    $email=publicEmail()?:'[Doplniť kontaktný e-mail]';
    $returns=($config['returns']??'')?:'[Doplniť adresu pre vrátenie tovaru a reklamácie]';
    $pickup=policySetting('pickup',"[{$missing[0]}]");
    $retention=policySetting('retention',"[{$missing[1]}]");
    $supervisor=policySetting('supervisor',"[{$missing[2]}]");
    $url=($config['shop_url']??'')?:"[{$missing[3]}]";
    if($lang!=='sk'&&in_array($lang,LANGS,true)){
        $start=t('start');
        $soi='https://www.soi.sk/alternativne-riesenie-spotrebitelskych-sporov';
        $docs=require __DIR__."/policies-$lang.php";
        return array_combine(['terms','withdrawal','complaints','privacy'],$docs);
    }
    return [
    'terms'=>"Obchodné podmienky · GeoVíkend 2027

Predávajúci
$seller
E-mail: $email
Orgán dohľadu: $supervisor

Objednávka
Predávame spotrebiteľom na súkromné účely. Vyberte počet kusov, pri tričku aj strih a veľkosť. Pred odoslaním si v súhrne skontrolujte výber, cenu a svoje údaje. Zmeny urobíte priamo vo formulári. Objednávku s povinnosťou platby odošlete tlačidlom pod súhrnom. Zmluva vzniká prijatím potvrdenia objednávky e-mailom. Objednávku evidujeme elektronicky. Kópiu si môžete vyžiadať e-mailom.

Platba
Ceny sú v eurách vrátane DPH. Osobný odber je bez poplatku. Zaplaťte len bankovým prevodom podľa pokynov v potvrdení. Splatnosť je 14 dní od objednania, najneskôr 28. mája 2027. Pri objednaní v tento deň zaplaťte ešte v ten deň. Po splatnosti môžeme nezaplatenú objednávku po kontrole zrušiť. Ak ste zaplatili oneskorene, napíšte nám.

Prevzatie
Dohodnutý termín dodania je 29. mája 2027 na MEGA v Banskej Bystrici. $pickup
Po kontrole platby vám pošleme kód. Tovar vydáme osobe, ktorá ho predloží. Kód zdieľajte len s osobou, ktorú poveríte prevzatím. Tovar neposielame. Ak nemôžete prísť, napíšte nám. Po podujatí sa dohodneme individuálne. Samotné neprevzatie nenahrádza odstúpenie od zmluvy.",
    'withdrawal'=>"Odstúpenie od zmluvy

Bez uvedenia dôvodu môžete odstúpiť aj pred prevzatím alebo do 14 dní od prevzatia tovaru vami alebo vami určenou osobou okrem dopravcu. Pri oddelenom dodaní viacerých položiek jednej objednávky plynie lehota od prevzatia poslednej položky.

Pred uplynutím lehoty stačí odoslať jednoznačné oznámenie na $email alebo na adresu $returns. Na stránke $url môžete použiť funkciu „Odstúpiť od zmluvy tu“. Jej použitie potvrdíme bezodkladne e-mailom vrátane obsahu, dátumu a času. Vzor nižšie je dobrovoľný.

Prevzatý tovar odovzdajte alebo odošlite do 14 dní od odstúpenia na adresu $returns. Priame náklady na vrátenie znášate vy. Za zníženie hodnoty zodpovedáte iba pri zaobchádzaní nad rámec potrebný na zistenie vlastností a funkčnosti tovaru.

Prijaté platby za dotknutý tovar vrátime do 14 dní od oznámenia rovnakým spôsobom bez poplatku, pokiaľ sa nedohodneme inak. Pri prevzatom tovare môžeme počkať na jeho vrátenie alebo na doklad o odoslaní podľa toho, čo nastane skôr, ak sme neponúkli vlastné vyzdvihnutie.

Vzorový formulár na odstúpenie od zmluvy
Komu: $seller, $email
Týmto oznamujem, že odstupujem od zmluvy o kúpe tohto tovaru: __________
Dátum objednania / prevzatia: __________
Meno a priezvisko a adresa spotrebiteľa: __________
Dátum: __________
Podpis (iba pri podaní v listinnej podobe): __________",
    'complaints'=>"Reklamácie a riešenie sporov

Za vady, ktoré mal tovar pri dodaní a ktoré sa prejavia do dvoch rokov od dodania, zodpovedá predávajúci. Vadu vytknite do dvoch mesiacov od zistenia, najneskôr do konca tejto doby. Napíšte na $email alebo na adresu $returns. Opíšte vadu a pomôžte nám identifikovať nákup.

Vydáme vám písomné potvrdenie a oznámime lehotu na odstránenie vady. Môžete žiadať opravu alebo výmenu podľa zákonných podmienok. Za zákonom stanovených okolností máte právo na primeranú zľavu alebo odstúpenie od zmluvy.

Ak nie ste spokojní s vybavením, požiadajte nás o nápravu. Ak žiadosť zamietneme alebo neodpovieme do 30 dní od odoslania, môžete podať návrh na alternatívne riešenie sporu. Slovenská obchodná inšpekcia: https://www.soi.sk/alternativne-riesenie-spotrebitelskych-sporov",
    'privacy'=>"Ochrana osobných údajov

Prevádzkovateľ: $seller
Kontakt: $email

Meno, adresu, e-mail, výber tovaru, platbu a údaje o prevzatí spracúvame na uzavretie a plnenie zmluvy vrátane výdaja na podujatí. Bez povinných údajov objednávku nevieme vybaviť. GC nick a poznámka sú dobrovoľné a pomôžu pri vybavení objednávky. Účtovné záznamy, reklamácie a odstúpenia evidujeme aj na plnenie zákonných povinností.

Údaje používajú poverené osoby, poskytovatelia hostingu a e-mailu a podľa potreby účtovníctvo a banka. $retention

Používame relačný súbor cookie na zabezpečenie formulárov. V prehliadači sa ukladá jazyk a vybrané množstvá. Práva na prístup, opravu, vymazanie, obmedzenie spracúvania a prenosnosť si môžete v zákonnom rozsahu uplatniť e-mailom. Máte právo podať sťažnosť Úradu na ochranu osobných údajov SR."
    ];
}
function termsSnapshot(){
    $docs=policies();
    unset($docs['privacy']);
    return implode("\n\n",$docs);
}
