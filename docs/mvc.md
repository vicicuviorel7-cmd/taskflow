# TaskFlow - Commit 10
## Arhitectura MVC, Front Controller si Router

Autor: Vicicu Viorel
Grupa: IT2501
Disciplina: Programare Web II

### Scopul lucrarii
Am implementat arhitectura Model-View-Controller
pentru aplicatia TaskFlow, utilizand PHP 8.5.

### Componente realizate
1. Request - prelucrarea cererilor HTTP.
2. Response - generarea raspunsurilor HTML si JSON.
3. Router - gestionarea rutelor aplicatiei.
4. AbstractController - functii comune controllerelor.
5. DashboardController - statistici si dashboard.
6. ProjectController - afisarea proiectelor.
7. TaskController - sarcini si Kanban.
8. TeamController - gestionarea afisarii echipelor.
9. TimeEntryController - vizualizarea pontajelor.
10. Front Controller - public/index.php.

### Interfata grafica
Am realizat un design responsive cu meniu lateral,
carduri pentru statistici, tabele si Dark Mode.

### Baza de date
Am utilizat repository-urile implementate anterior
pentru citirea datelor prin conexiunea PDO.

### Securitate
Am utilizat escaparea datelor la afisarea in HTML
si interogari parametrizate pentru filtrarea datelor.

Aplicatia este inca in etapa de dezvoltare locala.
Autentificarea si autorizarea trebuie implementate
inainte de publicarea API-urilor.

### Testare
Am verificat sintaxa fisierelor PHP si functionarea
rutelor HTML si API. Rezultatele sunt documentate
prin capturi reale in directorul docs/images.

### Concluzie
Am integrat nivelul Repository cu arhitectura MVC
si am realizat interfata vizuala a aplicatiei TaskFlow.
