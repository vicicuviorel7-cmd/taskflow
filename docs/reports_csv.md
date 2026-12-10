# TASKFLOW - COMMIT 16
## Rapoarte, statistici si export CSV

Autor: Vicicu Viorel
Grupa: IT2501
Disciplina: Programare Web II
Tehnologii: PHP 8.5, MySQL, PDO, MVC, HTML, CSS

### 1. Scopul lucrarii

In cadrul Commitului 16 am dezvoltat
un modul de raportare pentru aplicatia
TaskFlow.

Am urmarit analizarea timpului lucrat
la proiecte si sarcini, filtrarea
inregistrarilor si exportul rezultatelor
in format CSV.

### 2. Validarea filtrelor

Am implementat ReportFilterValidator.

Am adaugat verificari pentru:
- Data de inceput
- Data de sfarsit
- Identificatorul proiectului
- Identificatorul utilizatorului

Am prevenit utilizarea unor intervale
calendaristice invalide.

### 3. Calcularea statisticilor

Am implementat ReportAggregator.

Am realizat:
- Calculul minutelor lucrate
- Conversia minutelor in ore
- Calcularea mediei
- Gruparea dupa proiect
- Gruparea dupa utilizator
- Gruparea dupa sarcina
- Gruparea dupa data

Am pastrat calculele principale
in minute intregi, pentru reducerea
erorilor de rotunjire.

### 4. Integrarea cu MySQL

Am implementat ReportDataService.

Am utilizat PDO si interogari
parametrizate pentru citirea datelor
din tabelele existente.

Am utilizat relatiile dintre:
- time_entries
- tasks
- projects
- users

Am respectat structura reala a
bazei de date, inclusiv coloana
minutes_worked.

### 5. Export CSV

Am implementat CsvReportExporter.

Am generat fisiere CSV care contin:
- Proiect ID
- Sarcina ID
- Utilizator ID
- Data
- Minute
- Ore
- Descriere

Am utilizat codificarea UTF-8
si am adaugat protectie impotriva
interpretarii textului introdus
de utilizatori ca formule Excel.

### 6. Arhitectura MVC

Am creat ReportController pentru
afisarea paginii Reports.

Am pastrat separarea dintre:
- Controller
- Service
- Validation
- Templates

Am creat un endpoint PHP separat
pentru descarcarea fisierului CSV.

### 7. Interfata grafica

Am realizat pagina Reports cu
un design modern si responsive.

Am implementat:
- Carduri de statistici
- Filtre pentru proiecte
- Filtre pentru utilizatori
- Selectarea perioadei
- Graficul distribuirii timpului
- Tabelul inregistrarilor
- Butonul Export CSV

Am adaugat acces la Rapoarte
din meniul aplicatiei si
din modulul Pontaj.

### 8. Securitatea

Am restrictionat accesul la
rapoarte pentru administrator.

Am verificat autentificarea
si rolul inainte de export.

Am validat parametrii primiti
prin URL si am utilizat PDO
pentru interogarile SQL.

Am aplicat escaparea datelor
afisate in paginile HTML.

### 9. Testare

Am pregatit teste pentru:
- Validarea filtrelor
- Calcularea statisticilor
- Gruparea si filtrarea datelor
- Citirea datelor din MySQL
- Generarea fisierelor CSV
- Protectia impotriva formulelor Excel
- Accesul administratorului
- Restrictionarea vizitatorilor
- Functionarea rutei Reports
- Compatibilitatea cu modulele existente

Am verificat Login-ul, Dashboardul,
Proiectele, Sarcinile, Kanbanul,
Pontajul si Dependentele.

### 10. Rezultatele testarii

Rezultatele efective sunt documentate
prin capturi reale din mediul local.

Numarul de teste reusite si esuate
este preluat din executia efectiva
a scripturilor PHP.

### 11. Concluzie

Prin realizarea Commitului 16 am
extins aplicatia TaskFlow cu
rapoarte si export CSV.

Am consolidat utilizarea PHP 8.5,
MySQL, PDO, MVC, validarea datelor
si verificarea permisiunilor.

Modulul faciliteaza monitorizarea
activitatilor si analiza
timpului lucrat in proiecte.
