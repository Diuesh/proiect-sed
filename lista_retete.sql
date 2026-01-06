-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Jan 06, 2026 at 09:29 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `site_retete`
--

-- --------------------------------------------------------

--
-- Table structure for table `lista_retete`
--

CREATE TABLE `lista_retete` (
  `id` int(11) NOT NULL,
  `titlu` varchar(150) NOT NULL,
  `descriere` text NOT NULL,
  `ingrediente` text NOT NULL,
  `mod_preparare` text NOT NULL,
  `timp_preparare` int(11) DEFAULT NULL,
  `portii` int(11) DEFAULT NULL,
  `dificultate` enum('usoara','medie','grea') DEFAULT 'medie',
  `id_utilizator` int(11) NOT NULL,
  `data_creare` timestamp NOT NULL DEFAULT current_timestamp(),
  `data_modificare` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('publicata','nepublicata') DEFAULT 'publicata'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lista_retete`
--

INSERT INTO `lista_retete` (`id`, `titlu`, `descriere`, `ingrediente`, `mod_preparare`, `timp_preparare`, `portii`, `dificultate`, `id_utilizator`, `data_creare`, `data_modificare`, `status`) VALUES
(1, 'Tiramisu', 'Tiramisu ce mai vrei', '- 500g mascarpone\r\n- 4-6 oua\r\n- 150g zahar pudra\r\n- 300g piscoturi\r\n- 300ml cafea\r\n- 2 linguri amareto\r\n- 2 linguri cacao\r\n- 2 linguri nes', 'Separam ouale iar galbenusul il amesteci cu zahar pana este omogen\r\nAdaugi mascarpone si-l incorporezi\r\nCele doua linguri de nes le amesteci cu putina apa si le adaugi in crema de mascarpone impreuna cu amareto\r\nSeparat mixam albusurile pana devin spuma si le incorporam in crema de mascarpone\r\nInmoi piscoturile in cafea si le pui in tava dupa care pui un strat de crema de mascarpone dupa care o iei de la capat\r\npresari cacao si-l pui la frigider minim 4 ore', 60, 8, 'medie', 1, '2025-11-29 19:11:48', '2025-11-29 20:03:47', 'publicata'),
(2, 'Prajitura cu blat de cacao si crema de vanilie', 'Bun si simplu ca la mama acasa pwp', 'Blat:\r\n- 2 oua\r\n- 1 praf sare\r\n- 180g zahar\r\n- 100ml lapte\r\n- 100ml ulei\r\n- 200g faina\r\n- 20g cacao\r\n- 1 lingurita praf de copt\r\nCrema:\r\n- 1 ou\r\n- 50g unt\r\n- 100g zahar\r\n- 500ml lapte\r\n- esenta de vanilie\r\nGlazura:\r\n- 100g ciocolata\r\n- 150ml frisca lichida\r\n\r\n- 200ml lapte ', 'Batem ouale cu praful de sare si zaharul pana isi dubleaza volumul\r\nAdaugam laptele si uleiul\r\nCernem faina, cacaua si praful de copt si incorporam\r\nPunem intr-o tava cu hartie de copt si punem la cuptor 180 grade, 40 minute\r\nbati oul cu zaharul intr-o oala, adaugi faina si omogenizezi\r\nIn timp ce amesteci pui laptele treptat\r\nPunem pe foc si amestecam continuu pana se ingroasa\r\nPunem untul si esenta si amesteci\r\nIntr-un castron pui ciocolata si frisca lichida si pui la cuptorul cu microunde 3 minute si amesteci\r\nDupa ce scoti blatul de pe foaia de copt il pui intr-o alta tava si ii faci gauri cu o scobitoare dupa pui laptele si crema fierbinte si dupa ce aceasta se raceste adaugi glazura\r\n', 90, 6, 'medie', 1, '2025-11-29 19:37:26', '2025-11-29 19:59:44', 'publicata'),
(3, 'Chiftele de legume cu dovlecei', 'Chiftele de legume cu dovlecei, cartofi și cașcaval – la cuptor sau la air fryer.', '250 g dovlecei\r\n250 g cartofi\r\n125 g morcovi\r\n125 g cașcaval\r\n125 g bacon cubulețe\r\n1 lingură de cremă de brânză\r\n2 ouă\r\n1-2 cepe verzi sau 1 ceapă medie veche\r\n2-3 căței de usturoi\r\nsare\r\npiper negru proaspăt măcinat\r\n70 g pesmet\r\nun pic de ulei pentru uns', 'Am dat legumele prin răzătoarea mare, le-am sărat lejer și le-am pus la scurs într-o strecurătoare.\r\nDupă vreo 15 minute am stors foarte bine legumele rase în pumni și le-am așezat într-un castron încăpător.\r\nAm ras cașcavalul, am tocat ceapa și usturoiul.\r\nÎntr-o tigaie rece am încălzit lent baconul ca să-și lase grăsime. Dacă aveți afumătură mai slabă atunci puneți 1 linguriță de ulei. Când cubulețele de bacon au început să sfârâie am pus peste ele ceapa și usturoiul tocate și le-am sotat împreună vreo 2 minute, fără să le ard.\r\nPeste legumele rase și stoarse bine am spart ouăle.\r\nAm adăugat cașcavalul ras, crema de brânză, mixul de bacon cu ceapă și usturoi din tigaie.\r\nAm asezonat cu sare și piper negru proaspăt măcinat.\r\nCa să se lege frumos compoziția pentru chiftele de legume am pus câteva linguri de pesmet simplu din pâine.\r\nAm amestecat totul și am lăsat castronul deoparte 10 minute ca pesmetul să se umfle bine, să absoarbă lichidele în exces din compoziție.\r\nAm pus cuptorul la preîncins la 180 C cu ventilație (căldură sus și jos) sau pe trapta medie spre înaltă la cele pe gaz. Am ales o tavă mare (33×42 cm) pe care am așternut-o cu hârtie de copt. Am porționat cu lingura 15 chiftele de legume pe care le-am modelat cu palmele unse cu un pic de ulei. Le-am aplatizat ușor și le-am aliniat în tavă. Am uns lejer fiecare chiftea cu o pensulă moale înmuiată în ulei.\r\nAm introdus tava cu chifteluțe în cuptorul preîncins și le-am copt cca. 25-30 de minute la 180 C. După primele 15 minute am întors tava ca să se rumenească uniform. ', 60, 15, 'medie', 2, '2025-12-06 19:54:58', '2025-12-06 19:54:58', 'publicata'),
(4, 'Mâncare de pui cu fasole păstăi', 'Mâncare de pui cu fasole păstăi, sos de roșii și usturoi – rețeta rapidă', 'cca. 750 g carne de pasăre (aripi, pulpe cu piele și os)\r\n500 g fasole păstăi (late sau fideluță, galbene sau verzi, proaspete sau congelate)\r\n3-4 cepe\r\n4-5 căței de usturoi\r\n1-2 ardei kapia\r\n500 g roșii proaspete sau 400 ml passata de roșii\r\n2 linguri de ulei de floarea soarelui\r\nsare\r\npiper negru proaspăt măcinat\r\npătrunjel verde tocat (pentru decor)', 'Am ales aripi de pui, dar nu este greșit dacă folosiți pulpe (inferioare, posterioare), preferabil cu piele și os. Le-am secționat în 2, așa cum se vede în imagine.\r\nAm pregătit ceapa, usturoiul, ardeii și roșiile. Eu am avut niște roșii cherry mai „obosite” iar iarna putem folosi conservă de roșii (cubulețe sau întregi).\r\nAm scos și fasolea verde de la congelator. Puteți folosi păstăi late sau fideluță, galbene sau verzi, în funcție de ce aveți la îndemână. Am tăiat roșiile și ardeii în cuburi.\r\nPuteți folosi atât fasole păstăi congelată cât și pusă la borcan.\r\nAm feliat cepele și am mărunțit usturoiul.\r\nAm ales o tigaie largă și mai adâncă în care am încins 2 linguri de ulei. Apoi am pus la rumenit aripioarele de pui, întorcându-le pe ambele fețe. Am lucrat la foc iute și am urmărit rumenirea pielii, nu doar albirea ei! Apoi am redus focul și am adăugat ceapa și usturoiul tocate (am păstrat 1/4 din usturoi pentru final). Am asezonat cu sare și piper negru proaspăt măcinat și am acoperit totul cu cun capac, amestecând ocazional în tigaie.\r\nDupă vreo 5 minute ceapa s-a înăbușit, devenind sticloasă. Am completat cu roșiile tăiate și cu 2 căni bune de apă caldă. Am lăsat totul la fiert cca. 20 de minute, cu capac pus pe întredeschis. Am mai verificat nivelul lichidului ca să nu scadă prea tare.\r\nSpre final am pus și păstăile de fasole verde și le-am lăsat și pe ele la fiert 5-7 minute. Ele sunt fragede și se gătesc repede. În plus, am dorit să păstrez culoarea verde viu a păstăilor, să nu se spălăcească.\r\nAm stins focul, am tras tigaia cu mâncare de pui cu fasole deoparte și am pus usturoiul păstrat deoparte. Acesta va da o aromă proaspătă foarte faină.', 80, 6, 'grea', 2, '2025-12-06 19:59:31', '2025-12-06 19:59:31', 'publicata'),
(5, 'Pizza cu 3 toppinguri', 'Pizza super tare de la mega', '500 g făină tip 650\r\n1 linguriță sare\r\n350 ml apă călduță\r\n10 g drojdie uscată\r\n1 lingură zahăr\r\n2 linguri ulei de măsline\r\n400 g roșii tocate la conservă\r\n1/2 linguriță oregano uscat\r\n5 frunze busuioc proaspăt, tocate\r\n400 g mozzarella uscată,dată pe răzătoarea mare\r\n1 zucchini mic tăiat felii\r\n1 zucchini mic tăiat felii\r\n12 fileuri anșoa în ulei\r\n150 g ricotta proaspătă\r\n150 g cârnați chorizo tăiați felii\r\n1 roșie galbenă tăiată felii\r\n1 mână de rucola\r\n10 frunze busuioc proaspăt\r\n1 (opțional) frunzulițede busuioc mov', '1. Pentru aluat. Într-un bol amestecă făina cu sarea. În alt bol amestecă apa, drojdia, zahărul și uleiul, până când zahărul și drojdia se dizolvă. Apoi adaugă compoziția lichidă peste făină și amestecă bine până se încorporează.\r\n2. Mai departe, frământă foarte bine până când obții un aluat omogen, apoi lasă-l la crescut într-un bol cu un prosop deasupra, timp de 35-40 de minute.\r\n3. Împarte aluatul crescut în 2 bucăți egale și mai lăsă-le 30 de minute acoperite cu un prosop.\r\n4. Întinde cu sucitorul o bucată de aluat în formă dreptunghiulară de 1 cm grosime și pune-o într-o tavă întinsă, tapetată cu puțină făină. Ai nevoie de o tavă de cuptor de 20 x 50 cm.\r\n5. Pentru sos. Amestecă toate ingredientele într-un bol, apoi unge aluatul uniform cu sosul de roșii.\r\n6. Asamblarea. Împarte din ochi aluatul în 3 părți egale, pentru că urmează să pui pe aceeași pizza din toate cele 3 toppinguri. Pe prima parte pune un strat de mozzarella, apoi felii de zucchini și fileuri de anșoa. Pe a doua parte pune o linguriță de ricotta. Pe a treia parte pune un strat de mozzarella, felii de chorizo și felii de roșii.\r\n7. Dă pizza la cuptorul preîncălzit la 250° C timp de 15 minute. Apoi scoate-o din cuptor, iar peste partea cu ricotta pune frunze de busuioc și peste cea cu chorizo pune frunze proaspete de rucola. Opțional, poți pune frunzulițe de busuioc mov peste partea cu zucchini și anșoa.\r\n8. Repetă pașii și pentru cealaltă pizza.\r\n9. Înainte de servire, presară câțiva stropi de ulei de măsline și, opțional, piper negru proaspăt râșnit.', 30, 6, 'medie', 3, '2026-01-06 20:18:41', '2026-01-06 20:18:41', 'publicata');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `lista_retete`
--
ALTER TABLE `lista_retete`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_utilizator` (`id_utilizator`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_titlu` (`titlu`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `lista_retete`
--
ALTER TABLE `lista_retete`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `lista_retete`
--
ALTER TABLE `lista_retete`
  ADD CONSTRAINT `lista_retete_ibfk_1` FOREIGN KEY (`id_utilizator`) REFERENCES `utilizatori` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
