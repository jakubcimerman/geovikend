<?php
const LANGS=['sk','en','cs','de','pl','hu'];
$words=[
    'limitedCoins'=>'Obe farebné vyhotovenia sú dostupné len v limitovanom počte. Po vypredaní už ďalšie geocoiny nevyrobíme.|Both finishes are available in limited quantities. Once they sell out, we won’t make any more.|Obě barevná provedení jsou dostupná jen v omezeném počtu. Po vyprodání už další geocoiny nevyrobíme.|Beide Farbvarianten sind nur in begrenzter Stückzahl erhältlich. Sobald sie ausverkauft sind, werden keine weiteren Geocoins hergestellt.|Obie wersje kolorystyczne są dostępne w ograniczonej liczbie egzemplarzy. Po wyprzedaniu zapasów nie będziemy produkować kolejnych geocoinów.|Mindkét színváltozat csak korlátozott darabszámban kapható. Ha elfogy a készlet, nem készítünk több geocoint.',
'payee'=>'Príjemca|Recipient|Příjemce|Empfänger|Odbiorca|Kedvezményezett',
'paymentAmount'=>'Suma|Amount|Částka|Betrag|Kwota|Összeg',
'reminder'=>'Pripomienka platby|Payment reminder|Připomenutí platby|Zahlungserinnerung|Przypomnienie o płatności|Fizetési emlékeztető',
'reminderText'=>'Platbu za vašu objednávku zatiaľ neevidujeme. Prosíme o úhradu bankovým prevodom. Ak ste už zaplatili, túto správu môžete ignorovať. Ďakujeme!|We haven’t recorded your payment yet. Please pay by bank transfer. If you have already paid, please disregard this message. Thank you!|Platbu za vaši objednávku zatím neevidujeme. Prosíme o úhradu bankovním převodem. Pokud jste již zaplatili, tuto zprávu můžete ignorovat. Děkujeme!|Wir haben Ihre Zahlung noch nicht verbucht. Bitte bezahlen Sie per Überweisung. Falls Sie bereits bezahlt haben, können Sie diese Nachricht ignorieren. Vielen Dank!|Nie odnotowaliśmy jeszcze wpłaty za zamówienie. Prosimy o płatność przelewem. Jeśli płatność została już dokonana, prosimy zignorować tę wiadomość. Dziękujemy!|A rendeléshez még nem rögzítettünk befizetést. Kérjük, fizessen banki átutalással. Ha már fizetett, hagyja figyelmen kívül ezt az üzenetet. Köszönjük!',
'dueDate'=>'Dátum splatnosti|Payment due date|Datum splatnosti|Fälligkeitsdatum|Termin płatności|Fizetési határidő',
'shop'=>'Obchod|Shop|Obchod|Shop|Sklep|Bolt',
'pickup'=>'Osobný odber na MEGA|Pickup at the MEGA only|Osobní odběr na MEGA|Nur Abholung beim MEGA|Odbiór na MEGA|Átvétel a MEGA rendezvényen',
'silver'=>'Strieborný geocoin|Silver geocoin|Stříbrný geocoin|Silberner Geocoin|Srebrny geocoin|Ezüst geocoin',
'copper'=>'Medený geocoin|Copper geocoin|Měděný geocoin|Kupferner Geocoin|Miedziany geocoin|Réz geocoin',
'pair'=>'Oba geocoiny|Both geocoins|Oba geocoiny|Beide Geocoins|Oba geocoiny|Mindkét geocoin',
'swg'=>'Sada SWG|SWG set|Sada SWG|SWG-Set|Zestaw SWG|SWG készlet',
'shirt'=>'Trackovateľné tričko|Trackable T-shirt|Tre­kovatelné tričko|Trackbares T-Shirt|Koszulka z kodem śledzenia|Nyomkövethető póló',
'M'=>'Pánske|Men|Pánské|Herren|Męskie|Férfi',
'W'=>'Dámske|Women|Dámské|Damen|Damskie|Női',
'sold'=>'Vypredané|Sold out|Vyprodáno|Ausverkauft|Wyprzedane|Elfogyott',
'info'=>'Ako nakúpiť|How to order|Jak nakoupit|So bestellen Sie|Jak zamówić|Vásárlási tudnivalók',
'seller'=>'Predávajúci|Seller|Prodávající|Verkäufer|Sprzedawca|Eladó',
'methods'=>'Platba iba bankovým prevodom v EUR. Tovar vydávame výhradne na MEGA po pripísaní platby. Tovar neposielame.|Pay by EUR bank transfer only. Collect paid orders at the MEGA only. No shipping.|Platba pouze bankovním převodem v EUR. Zaplacené zboží vydáváme pouze na MEGA. Zboží neposíláme.|Nur Überweisung in EUR. Abholung ausschließlich beim MEGA nach Zahlungseingang. Kein Versand.|Płatność wyłącznie przelewem w EUR. Odbiór po zaksięgowaniu wpłaty tylko na MEGA. Bez wysyłki.|Fizetés kizárólag euróban, banki átutalással. Átvétel csak a MEGA rendezvényen, a jóváírás után. Nincs postázás.',
'how'=>'Údaje k platbe dostanete e-mailom. Po overení platby pošleme kód na vyzdvihnutie. Ak nemôžete prísť, kontaktujte nás.|We email payment instructions and, after checking payment, a pickup code. Contact us if you cannot attend.|Údaje k platbě zašleme e-mailem, po ověření platby i kód k vyzvednutí. Pokud nemůžete přijít, kontaktujte nás.|Zahlungsdaten und nach Zahlungseingang den Abholcode erhalten Sie per E-Mail. Kontaktieren Sie uns, falls Sie nicht kommen können.|Dane do przelewu, a po potwierdzeniu płatności kod odbioru, wyślemy e-mailem. Skontaktuj się z nami, jeśli nie możesz przyjechać.|A fizetési adatokat, majd a jóváírás után az átvételi kódot e-mailben küldjük. Ha nem tud eljönni, írjon nekünk.',
'cancel'=>'Zrušenie objednávky a vrátenie peňazí|Cancellation and refunds|Zrušení objednávky a vrácení peněz|Widerruf und Erstattung|Anulowanie i zwroty|Elállás és visszatérítés',
'withdraw'=>'Aj po zaplatení môžete odstúpiť od zmluvy pred prevzatím alebo spravidla do 14 dní od prevzatia tovaru. Napíšte nám e-mail s číslom objednávky a uveďte, od ktorej kúpy odstupujete.|Even after payment you can withdraw before pickup or generally within 14 days of receipt. Email us your order number and specify which purchase you wish to cancel.|I po zaplacení můžete odstoupit před převzetím nebo zpravidla do 14 dnů od převzetí. Napište nám e-mail s číslem objednávky a uveďte, od které koupě odstupujete.|Auch nach Zahlung können Sie vor Abholung oder in der Regel innerhalb von 14 Tagen nach Erhalt widerrufen. Nennen Sie uns per E-Mail Bestellnummer und betroffenen Kauf.|Nawet po zapłacie możesz odstąpić od umowy przed odbiorem lub zwykle w ciągu 14 dni od odbioru. Wyślij e-mail z numerem zamówienia i wskaż, której umowy dotyczy odstąpienie.|Fizetés után is elállhat a vásárlástól az átvétel előtt vagy általában az átvételtől számított 14 napon belül. E-mailben adja meg a rendelésszámot és az érintett vásárlást.',
'refund'=>'Platbu vrátime do 14 dní od oznámenia o odstúpení. Ak ste tovar prevzali, vráťte ho do 14 dní od odstúpenia. S platbou môžeme počkať na vrátenie tovaru alebo doklad o jeho odoslaní.|We refund within 14 days of notice. Return collected goods within 14 days of withdrawal. We may wait for the goods or proof of dispatch before refunding.|Platbu vrátíme do 14 dnů od oznámení. Převzaté zboží vraťte do 14 dnů od odstoupení. S platbou můžeme počkat na zboží nebo doklad o odeslání.|Wir erstatten innerhalb von 14 Tagen ab Widerruf. Geben Sie abgeholte Ware binnen 14 Tagen nach Widerruf zurück. Wir können die Erstattung bis zum Erhalt der Ware oder des Versandnachweises zurückhalten.|Zwrot płatności nastąpi w ciągu 14 dni od zgłoszenia. Zwróć odebrany towar w ciągu 14 dni od odstąpienia. Możemy poczekać na towar lub dowód wysyłki.|Az értesítéstől számított 14 napon belül visszafizetjük az összeget. Az átvett árut az elállástól számított 14 napon belül küldje vissza. A visszatérítéssel megvárhatjuk az árut vagy a feladás igazolását.',
'close'=>'Zavrieť|Close|Zavřít|Schließen|Zamknij|Bezárás',
'billing'=>'Fakturačné údaje|Billing details|Fakturační údaje|Rechnungsdaten|Dane do faktury|Számlázási adatok',
'name'=>'Meno a priezvisko|Full name|Jméno a příjmení|Vor- und Nachname|Imię i nazwisko|Teljes név',
'nick'=>'GC nick|Geocaching nickname|Přezdívka|Geocaching-Name|Pseudonim|Becenév',
'email'=>'E-mail|Email|E-mail|E-Mail|E-mail|E-mail',
'street'=>'Ulica a číslo|Street and number|Ulice a číslo|Straße und Hausnummer|Ulica i numer|Utca és házszám',
'city'=>'Mesto|City|Město|Ort|Miasto|Város',
'zip'=>'PSČ|Postal code|PSČ|PLZ|Kod pocztowy|Irányítószám',
'country'=>'Krajina|Country|Země|Land|Kraj|Ország',
'note'=>'Poznámka (nepovinná)|Note (optional)|Poznámka (nepovinná)|Hinweis (optional)|Uwagi (opcjonalne)|Megjegyzés (opcionális)',
'private'=>'Predávame len na súkromné účely. Faktúry na firmu nevystavujeme.|Private purchases only. We do not issue business invoices.|Prodej pouze pro soukromé účely. Faktury na firmu nevystavujeme.|Nur für Privatkäufe. Keine Firmenrechnungen.|Tylko zakupy prywatne. Nie wystawiamy faktur na firmę.|Kizárólag magáncélú vásárlás. Céges számlát nem állítunk ki.',
'total'=>'Spolu s DPH|Total incl. VAT|Celkem s DPH|Gesamt inkl. MwSt.|Razem z VAT|Összesen áfával',
'pay'=>'Bankový prevod do|Bank transfer due by|Bankovní převod do|Überweisung bis|Przelew do|Átutalás határideje',
'buy'=>'Objednať s povinnosťou platby|Place order and pay by transfer|Objednat s povinností platby|Zahlungspflichtig bestellen|Zamawiam i płacę|Megrendelés fizetési kötelezettséggel',
'done'=>'Objednávka|Order|Objednávka|Bestellung|Zamówienie|Rendelés',
'closed'=>'Obchod je zatvorený.|Shop closed.|Obchod je uzavřen.|Shop geschlossen.|Sklep zamknięty.|A bolt zárva.',
'invalid'=>'Skontrolujte údaje a množstvá.|Check details and quantities.|Zkontrolujte údaje a množství.|Angaben und Mengen prüfen.|Sprawdź dane i ilości.|Ellenőrizze az adatokat és mennyiségeket.',
'limit'=>'Limit je 5 ks na produkt vrátane predošlých objednávok.|Limit of 5 per product including previous orders.|Limit 5 ks včetně předchozích objednávek.|Maximal 5 je Produkt einschließlich früherer Bestellungen.|Limit 5 sztuk z poprzednimi zamówieniami.|Termékenként legfeljebb 5 a korábbi rendelésekkel együtt.',
'changed'=>'Skontrolujte cenu a dostupnosť.|Check price and availability.|Ověřte cenu a dostupnost.|Preis und Bestand prüfen.|Sprawdź cenę i dostępność.|Ellenőrizze az árat és a készletet.',
'code'=>'Kód na vyzdvihnutie|Pickup code|Kód k vyzvednutí|Abholcode|Kod odbioru|Átvételi kód',
];
function t($key){
    global $words,$lang;
    return explode('|',$words[$key])[array_search($lang,LANGS,true)];
}
$words+=[
'terms'=>'Obchodné podmienky|Terms|Obchodní podmínky|AGB|Regulamin|Feltételek',
'privacy'=>'Ochrana osobných údajov|Privacy|Ochrana osobních údajů|Datenschutz|Prywatność|Adatvédelem',
'complaints'=>'Reklamácie|Complaints|Reklamace|Reklamationen|Reklamacje|Panaszok',
'withdrawal'=>'Poučenie a vzorový formulár|Withdrawal instructions and template|Poučení a vzorový formulář|Widerrufsbelehrung und Musterformular|Pouczenie i formularz|Elállási tájékoztató és minta',
'start'=>'Odstúpiť od zmluvy tu|Withdraw from the contract here|Odstoupit od smlouvy zde|Hier Vertrag widerrufen|Odstąp od umowy tutaj|Elállás a szerződéstől itt',
'confirm'=>'Potvrdiť odstúpenie od zmluvy|Confirm withdrawal|Potvrdit odstoupení od smlouvy|Widerruf bestätigen|Potwierdź odstąpienie|Elállás megerősítése',
'review'=>'Súhrn objednávky|Order summary|Souhrn objednávky|Bestellübersicht|Podsumowanie zamówienia|Rendelés összesítése',
'received'=>'Odstúpenie sme prijali.|Withdrawal received.|Odstoupení jsme přijali.|Widerruf eingegangen.|Otrzymaliśmy odstąpienie.|Az elállást megkaptuk.',
'failed'=>'E-mail sa nepodarilo odoslať. Uložte si potvrdenie.|Email failed. Save this receipt.|E-mail se nepodařilo odeslat. Uložte si potvrzení.|E-Mail fehlgeschlagen. Bestätigung speichern.|Nie wysłano e-maila. Zapisz potwierdzenie.|Sikertelen e-mail. Mentse el az igazolást.',
'optional'=>'voliteľné|optional|volitelné|optional|opcjonalne|nem kötelező',
];
$words['cut']='Strih|Cut|Střih|Schnitt|Krój|Szabás';
$words['size']='Veľkosť|Size|Velikost|Größe|Rozmiar|Méret';
$words['print']='Vytlačiť / uložiť PDF|Print / save PDF|Vytisknout / uložit PDF|Drucken / PDF speichern|Drukuj / zapisz PDF|Nyomtatás / PDF mentése';
$words['separate']='Samostatne|Bought separately|Samostatně|Einzelkauf|Osobno|Külön vásárolva';
$words['few']='Posledné kusy na sklade: %d|Only %d left|Poslední kusy skladem: %d|Nur noch %d verfügbar|Pozostało tylko: %d|Már csak %d elérhető';
$words['one']='Posledný kus na sklade|Only 1 left|Poslední kus skladem|Nur noch 1 verfügbar|Ostatnia sztuka|Már csak 1 elérhető';
$words['shared']='Po započítaní ostatných položiek môžete vybrať najviac %d.|With your other selections, you can choose up to %d.|Po započtení ostatních položek můžete vybrat nejvýše %d.|Mit Ihrer übrigen Auswahl sind höchstens %d möglich.|Po uwzględnieniu pozostałych pozycji możesz wybrać maksymalnie %d.|A többi tétel mellett legfeljebb %d választható.';
$words['gone']='Medzitým sa tovar vypredal.|This item sold out while you were ordering.|Mezitím se zboží vyprodalo.|Dieser Artikel ist inzwischen ausverkauft.|W międzyczasie produkt został wyprzedany.|A termék időközben elfogyott.';
$words['shortage']='Dostupné množstvo sa zmenilo.|Availability has changed.|Dostupné množství se změnilo.|Die verfügbare Menge hat sich geändert.|Dostępna ilość się zmieniła.|Az elérhető mennyiség megváltozott.';
$words['retry']='Objednávka nebola vytvorená. Skontrolujte aktualizovaný výber a odošlite objednávku znova.|Your order was not placed. Review the updated selection and submit again.|Objednávka nebyla vytvořena. Zkontrolujte aktualizovaný výběr a odešlete objednávku znovu.|Die Bestellung wurde nicht aufgegeben. Prüfen Sie die aktualisierte Auswahl und bestellen Sie erneut.|Zamówienie nie zostało złożone. Sprawdź aktualny wybór i złóż zamówienie ponownie.|A rendelést nem rögzítettük. Ellenőrizze a frissített tételeket és küldje el újra.';
function remainingLabel($n){
    return $n===1?t('one'):sprintf(t('few'),$n);
}

$words['shopAddress']='Adresa e-shopu|Shop URL|Adresa obchodu|Shop-Adresse|Adres sklepu|Webáruház címe';

// Product descriptions and manufacturer details, shown in the photo viewer.
const PRODUCT_COPY=[
    'silver'=>[
        'sk'=>"Pamätný geocoin zo Stredoslovenského Geovíkendu 2027 v striebornom vyhotovení.\n\nStrieborná farba odkazuje na bohatú banícku históriu Banskej Bystrice a jej okolia, kde sa v minulosti popri medi ťažilo aj striebro.\n\nKaždý geocoin má vlastný trackovací kód. Môžete si ho pridať do zbierky alebo ho vyslať na cestu z kešky do kešky.",
        'en'=>"A commemorative geocoin from Stredoslovenský Geovíkend 2027 in a silver finish.\n\nIts colour recalls the mining heritage of Banská Bystrica and the surrounding hills, where silver was mined alongside copper.\n\nEach geocoin has its own tracking code. Add it to your collection or send it travelling from cache to cache.",
        'cs'=>"Pamětní geocoin ze Stredoslovenského Geovíkendu 2027 ve stříbrném provedení.\n\nStříbrná barva připomíná bohatou hornickou historii Banské Bystrice a jejího okolí, kde se vedle mědi těžilo i stříbro.\n\nKaždý geocoin má vlastní trackovací kód. Můžete si ho přidat do sbírky nebo ho poslat na cestu z kešky do kešky.",
        'de'=>"Ein Erinnerungsgeocoin zum Stredoslovenský Geovíkend 2027 in silberfarbener Ausführung.\n\nDie Farbe erinnert an die Bergbaugeschichte von Banská Bystrica und Umgebung, wo neben Kupfer auch Silber abgebaut wurde.\n\nJeder Geocoin hat einen eigenen Trackingcode. Nimm ihn in deine Sammlung auf oder schicke ihn von Cache zu Cache auf Reisen.",
        'pl'=>"Pamiątkowy geocoin z wydarzenia Stredoslovenský Geovíkend 2027 w kolorze srebrnym.\n\nKolor nawiązuje do górniczej historii Bańskiej Bystrzycy i okolic, gdzie oprócz miedzi wydobywano także srebro.\n\nKażdy geocoin ma własny kod śledzenia. Dodaj go do swojej kolekcji lub wyślij w podróż od skrytki do skrytki.",
        'hu'=>"A Stredoslovenský Geovíkend 2027 ezüstszínű emlékérméje.\n\nSzíne Besztercebánya és környéke bányászmúltját idézi, ahol a réz mellett ezüstöt is bányásztak.\n\nMinden geocoin saját követőkóddal rendelkezik. Tedd a gyűjteményedbe, vagy indítsd útnak ládáról ládára.",
    ],
    'copper'=>[
        'sk'=>"Pamätný geocoin zo Stredoslovenského Geovíkendu 2027 v medenom vyhotovení.\n\nMeď je neodmysliteľne spätá s históriou Banskej Bystrice. Práve ťažba a spracovanie medi preslávili mesto ďaleko za hranicami Slovenska a inšpirovali nás pri výbere farby geocoinu.\n\nKaždý geocoin má vlastný trackovací kód. Ak ho vysielate do sveta, môžete sledovať, kam až sa tento kúsok Banskej Bystrice dostane.",
        'en'=>"A commemorative geocoin from Stredoslovenský Geovíkend 2027 in a copper finish.\n\nCopper mining and processing made Banská Bystrica famous far beyond Slovakia. That history inspired the warm copper colour of this geocoin.\n\nEach geocoin has its own tracking code. Send it out into the world and see how far this little piece of Banská Bystrica travels.",
        'cs'=>"Pamětní geocoin ze Stredoslovenského Geovíkendu 2027 v měděném provedení.\n\nTěžba a zpracování mědi proslavily Banskou Bystrici daleko za hranicemi Slovenska. Právě tato historie nás inspirovala při výběru barvy geocoinu.\n\nKaždý geocoin má vlastní trackovací kód. Pošlete ho do světa a sledujte, kam až se tento kousek Banské Bystrice dostane.",
        'de'=>"Ein Erinnerungsgeocoin zum Stredoslovenský Geovíkend 2027 in kupferfarbener Ausführung.\n\nKupferbergbau und Kupferverarbeitung machten Banská Bystrica weit über die Grenzen der Slowakei hinaus bekannt. Diese Geschichte hat uns bei der Farbwahl inspiriert.\n\nJeder Geocoin hat einen eigenen Trackingcode. Schicke ihn auf Reisen und verfolge, wie weit dieses kleine Stück Banská Bystrica kommt.",
        'pl'=>"Pamiątkowy geocoin z wydarzenia Stredoslovenský Geovíkend 2027 w kolorze miedzianym.\n\nWydobycie i obróbka miedzi rozsławiły Bańską Bystrzycę daleko poza granicami Słowacji. To właśnie ta historia zainspirowała nas do wyboru koloru geocoina.\n\nKażdy geocoin ma własny kod śledzenia. Wyślij go w świat i zobacz, jak daleko dotrze ten mały kawałek Bańskiej Bystrzycy.",
        'hu'=>"A Stredoslovenský Geovíkend 2027 rézszínű emlékérméje.\n\nA rézbányászat és a rézfeldolgozás Szlovákia határain túl is híressé tette Besztercebányát. Ez a múlt ihlette a geocoin színét.\n\nMinden geocoin saját követőkóddal rendelkezik. Indítsd útnak, és kövesd nyomon, milyen messzire jut el Besztercebánya egy kis darabja.",
    ],
    'pair'=>[
        'sk'=>"Neviete sa rozhodnúť medzi strieborným a medeným vyhotovením? Nemusíte!\n\nZískajte oba pamätné geocoiny zo Stredoslovenského Geovíkendu 2027 za zvýhodnenú cenu. Obe farby sú inšpirované bohatou baníckou históriou Banskej Bystrice a jej okolia.\n\nKaždý z geocoinov má vlastný trackovací kód. Jeden si môžete nechať na pamiatku a druhý poslať do sveta.",
        'en'=>"Can’t decide between silver and copper? You can have both!\n\nGet both Stredoslovenský Geovíkend 2027 commemorative geocoins at a special price. Both finishes were inspired by the mining heritage of Banská Bystrica and the surrounding area.\n\nEach geocoin has its own tracking code. Keep one as a souvenir and send the other out into the world.",
        'cs'=>"Nemůžete se rozhodnout mezi stříbrným a měděným provedením? Nemusíte!\n\nPořiďte si oba pamětní geocoiny ze Stredoslovenského Geovíkendu 2027 za zvýhodněnou cenu. Obě barvy připomínají hornickou historii Banské Bystrice a okolí.\n\nKaždý geocoin má vlastní trackovací kód. Jeden si můžete nechat na památku a druhý poslat do světa.",
        'de'=>"Silber oder Kupfer? Hol dir einfach beide!\n\nBeide Erinnerungsgeocoins zum Stredoslovenský Geovíkend 2027 gibt es zusammen zum Vorteilspreis. Die Farben erinnern an die Bergbaugeschichte von Banská Bystrica und Umgebung.\n\nJeder Geocoin hat einen eigenen Trackingcode. Behalte einen als Andenken und schicke den anderen auf Reisen.",
        'pl'=>"Srebrny czy miedziany? Nie musisz wybierać!\n\nKup oba pamiątkowe geocoiny z wydarzenia Stredoslovenský Geovíkend 2027 w korzystnej cenie. Oba kolory nawiązują do górniczej historii Bańskiej Bystrzycy i okolic.\n\nKażdy geocoin ma własny kod śledzenia. Jeden możesz zachować na pamiątkę, a drugi wysłać w świat.",
        'hu'=>"Ezüstszínű vagy rézszínű? Nem kell választanod!\n\nSzerezd meg kedvezményes áron a Stredoslovenský Geovíkend 2027 mindkét emlékérméjét. A két színt Besztercebánya és környéke bányászmúltja ihlette.\n\nMindkét geocoinnak saját követőkódja van. Az egyiket megtarthatod emlékbe, a másikat pedig útnak indíthatod.",
    ],
    'swg'=>[
        'sk'=>'Sedem SWG od Recoila k Stredoslovenskému Geovíkendu 2027. V predpredaji sú dostupné len ako kompletná sada.',
        'en'=>'Seven SWGs by Recoil for Stredoslovenský Geovíkend 2027. Only complete sets are available for pre-order.',
        'cs'=>'Sedm SWG od Recoila ke Stredoslovenskému Geovíkendu 2027. V předprodeji jsou k dispozici pouze jako kompletní sada.',
        'de'=>'Sieben SWGs von Recoil zum Stredoslovenský Geovíkend 2027. Im Vorverkauf gibt es nur das komplette Set.',
        'pl'=>'Siedem SWG autorstwa Recoila na Stredoslovenský Geovíkend 2027. W przedsprzedaży dostępne wyłącznie w komplecie.',
        'hu'=>'Hét SWG Recoiltól a Stredoslovenský Geovíkend 2027 alkalmából. Elővételben csak a teljes készlet vásárolható meg.',
    ],
    'shirt'=>[
        'sk'=>"Staňte sa aj vy trackovateľným!\n\nNa prednej strane trička nájdete originálny motív Stredoslovenského Geovíkendu 2027 a na zadnej strane unikátny trackovací kód, vďaka ktorému vás budú môcť ostatní kešeri objavovať a logovať.\n\nČi už na eventoch, pri hľadaní kešiek alebo na potulkách svetom – nikdy neviete, kde vás niekto objaví!\n\nTričko je dostupné v pánskom aj dámskom strihu.",
        'en'=>"Become a trackable yourself!\n\nAn original Stredoslovenský Geovíkend 2027 design on the front and a unique tracking code on the back let fellow geocachers discover you and log the encounter.\n\nAt an event, out caching or travelling the world – you never know where you’ll be discovered!\n\nAvailable in men’s and women’s cuts.",
        'cs'=>"Staňte se i vy trackovatelnými!\n\nNa přední straně trička najdete originální motiv Stredoslovenského Geovíkendu 2027 a na zádech jedinečný trackovací kód, díky kterému vás ostatní kačeři mohou objevit a zalogovat.\n\nNa eventu, při hledání kešek nebo na cestách po světě – nikdy nevíte, kde vás někdo objeví!\n\nTričko je k dispozici v pánském i dámském střihu.",
        'de'=>"Werde selbst zum Trackable!\n\nVorne trägt das T-Shirt ein Motiv zum Stredoslovenský Geovíkend 2027. Mit dem einzigartigen Trackingcode auf dem Rücken können andere Geocacher dich entdecken und loggen.\n\nOb beim Event, auf der Cachesuche oder auf Reisen – wer weiß, wo du entdeckt wirst!\n\nIn Damen- und Herrenschnitten erhältlich.",
        'pl'=>"Daj się odkryć innym keszerom!\n\nZ przodu koszulki znajdziesz oryginalną grafikę wydarzenia Stredoslovenský Geovíkend 2027, a na plecach unikalny kod śledzenia. Dzięki niemu inni keszerzy mogą odnotować spotkanie z Tobą w swoich logach.\n\nNa evencie, podczas szukania skrytek czy w podróży – nigdy nie wiadomo, gdzie ktoś Cię odkryje!\n\nKoszulka dostępna w kroju damskim i męskim.",
        'hu'=>"Legyél te is nyomon követhető!\n\nA póló elején a Stredoslovenský Geovíkend 2027 egyedi grafikája látható, a hátán pedig egy saját követőkód, amellyel más geoládászok naplózhatják a találkozást.\n\nEgy rendezvényen, ládakeresés közben vagy a világot járva – sosem tudhatod, hol fedeznek fel!\n\nFérfi és női szabással is kapható.",
    ],
];
function productInfo($sku){
    global $lang;
    $copy=PRODUCT_COPY[$sku];
    $description=trim($copy[$lang])?:$copy['sk'];
    if(in_array($sku,['silver','copper','pair'],true)){
        $description.="\n\n".t('limitedCoins');
    }
    return $description;
}

$words+=[
'orderStatus'=>'Stav objednávky|Order status|Stav objednávky|Bestellstatus|Status zamówienia|Rendelés állapota',
'statusWaiting'=>'Čakáme na platbu|Awaiting payment|Čekáme na platbu|Zahlung ausstehend|Oczekujemy na płatność|Fizetésre vár',
'statusOverdue'=>'Po splatnosti|Payment overdue|Po splatnosti|Zahlung überfällig|Po terminie płatności|Lejárt fizetési határidő',
'statusManual'=>'Platby kontrolujeme ručne. Ak ste už zaplatili, počkajte na potvrdenie e-mailom. Neplaťte znova.|We check transfers manually. If you have already paid, please wait for our confirmation email. Do not pay again.|Platby kontrolujeme ručně. Pokud jste už zaplatili, počkejte na potvrzení e-mailem. Neplaťte znovu.|Wir prüfen Überweisungen manuell. Falls Sie bereits bezahlt haben, warten Sie bitte auf unsere Bestätigung per E-Mail. Zahlen Sie nicht erneut.|Przelewy sprawdzamy ręcznie. Jeśli płatność została już dokonana, poczekaj na potwierdzenie e-mailem. Nie płać ponownie.|Az átutalásokat kézzel ellenőrizzük. Ha már fizetett, várja meg a visszaigazoló e-mailt. Ne fizessen újra.',
'statusPaid'=>'Platba potvrdená|Payment confirmed|Platba potvrzena|Zahlung bestätigt|Płatność potwierdzona|Fizetés visszaigazolva',
'statusPickup'=>'Pri prevzatí na MEGA ukážte kód z posledného e-mailu s kódom na vyzdvihnutie.|At the MEGA, show the most recent pickup code sent to you by email.|Při převzetí na MEGA ukažte poslední kód k vyzvednutí zaslaný e-mailem.|Zeigen Sie beim MEGA den zuletzt per E-Mail erhaltenen Abholcode vor.|Przy odbiorze na MEGA pokaż ostatni kod odbioru przesłany e-mailem.|A MEGA rendezvényen átvételkor mutassa be az e-mailben kapott legutóbbi átvételi kódot.',
'statusCollected'=>'Objednávka prevzatá|Order collected|Objednávka převzata|Bestellung abgeholt|Zamówienie odebrane|Rendelés átvéve',
'statusCancelled'=>'Objednávka zrušená|Order cancelled|Objednávka zrušena|Bestellung storniert|Zamówienie anulowane|Rendelés törölve',
'statusInvalid'=>'Odkaz na objednávku je neplatný.|This order link is invalid.|Odkaz na objednávku je neplatný.|Dieser Bestelllink ist ungültig.|Link do zamówienia jest nieprawidłowy.|A rendelési hivatkozás érvénytelen.',
'statusPrivate'=>'Tento odkaz si uschovajte a nezdieľajte ho s inými osobami.|Save this link and keep it private.|Tento odkaz si uschovejte a nesdílejte ho s ostatními.|Bewahren Sie diesen Link auf und geben Sie ihn nicht weiter.|Zachowaj ten link i nie udostępniaj go innym.|Őrizze meg ezt a hivatkozást, és ne ossza meg másokkal.',
];

const SWG_CONTENTS=[
    'swgMain'=>['Stredoslovenský Geovíkend 2027'],
    'swgEvents'=>['SG27 – Opekačka','SG27 – Nočná hra','SG27 – Východ slnka','SG27 – CITO','SG27 – Dovidenia'],
    'swgTeam'=>['Stredoslováci'],
];
$words+=[
    'swgDetails'=>'Čo obsahuje sada?|What’s in the set?|Co sada obsahuje?|Was ist im Set enthalten?|Co zawiera zestaw?|Mit tartalmaz a készlet?',
    'swgMain'=>'Hlavné SWG|Main event SWG|Hlavní SWG|SWG zum Hauptevent|SWG głównego wydarzenia|A fő esemény SWG-je',
    'swgEvents'=>'SWG sprievodných eventov|Side event SWGs|SWG doprovodných eventů|SWGs der Begleitevents|SWG wydarzeń towarzyszących|A kísérőesemények SWG-i',
    'swgTeam'=>'SWG organizátorov|Organisers’ SWG|SWG organizátorů|SWG des Orga-Teams|SWG organizatorów|A szervezők SWG-je',
    'swgSingles'=>'Jednotlivé SWG si budete môcť kúpiť iba priamo na MEGA evente, ak sa dovtedy nevypredajú.|Individual SWGs will be sold only at the MEGA event, subject to availability.|Jednotlivá SWG si budete moci koupit pouze přímo na MEGA eventu, pokud se do té doby nevyprodají.|Einzelne SWGs gibt es nur vor Ort beim MEGA-Event, solange der Vorrat reicht.|Pojedyncze SWG będzie można kupić wyłącznie na miejscu podczas wydarzenia MEGA, o ile nie wyprzedadzą się wcześniej.|Az SWG-k egyenként csak a MEGA rendezvényen vásárolhatók meg, ha addig nem fogynak el.',
];
