<?php
const LANGS=['sk','en','cs','de','pl','hu'];
$words=[
'shop'=>'Obchod|Shop|Obchod|Shop|Sklep|Bolt',
'pickup'=>'Osobný odber na MEGA|Pickup at the MEGA only|Osobní odběr na MEGA|Nur Abholung beim MEGA|Odbiór na MEGA|Átvétel a MEGA rendezvényen',
'silver'=>'Strieborný geocoin|Silver geocoin|Stříbrný geocoin|Silberner Geocoin|Srebrny geocoin|Ezüst geocoin',
'copper'=>'Medený geocoin|Copper geocoin|Měděný geocoin|Kupferner Geocoin|Miedziany geocoin|Réz geocoin',
'pair'=>'Oba geocoiny|Both geocoins|Oba geocoiny|Beide Geocoins|Oba geocoiny|Mindkét geocoin',
'swg'=>'Sada SWG|SWG set|Sada SWG|SWG-Set|Zestaw SWG|SWG készlet',
'shirt'=>'Tre­kovateľné tričko|Trackable T-shirt|Tre­kovatelné tričko|Trackbares T-Shirt|Koszulka z kodem śledzenia|Nyomkövethető póló',
'M'=>'Pánske|Men|Pánské|Herren|Męskie|Férfi',
'W'=>'Dámske|Women|Dámské|Damen|Damskie|Női',
'stock'=>'Dostupné|Available|K dispozici|Verfügbar|Dostępne|Elérhető',
'billing'=>'Fakturačné údaje|Billing details|Fakturační údaje|Rechnungsdaten|Dane do faktury|Számlázási adatok',
'name'=>'Meno a priezvisko|Full name|Jméno a příjmení|Vor- und Nachname|Imię i nazwisko|Teljes név',
'nick'=>'Prezývka|Geocaching nickname|Přezdívka|Geocaching-Name|Pseudonim|Becenév',
'email'=>'E-mail|Email|E-mail|E-Mail|E-mail|E-mail',
'street'=>'Ulica a číslo|Street and number|Ulice a číslo|Straße und Hausnummer|Ulica i numer|Utca és házszám',
'city'=>'Mesto|City|Město|Ort|Miasto|Város',
'zip'=>'PSČ|Postal code|PSČ|PLZ|Kod pocztowy|Irányítószám',
'country'=>'Krajina|Country|Země|Land|Kraj|Ország',
'note'=>'Poznámka (nepovinná)|Note (optional)|Poznámka (nepovinná)|Hinweis (optional)|Uwagi (opcjonalne)|Megjegyzés (opcionális)',
'private'=>'Nakupujem ako spotrebiteľ.|I am buying as a consumer.|Nakupuji jako spotřebitel.|Ich kaufe als Verbraucher ein.|Kupuję jako konsument.|Magánszemélyként vásárolok.',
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
