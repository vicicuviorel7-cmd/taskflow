# TASKFLOW - COMMIT 17
## Monitorizarea termenelor-limita si alertelor

Autor: Vicicu Viorel
Grupa: IT2501
Disciplina: Programare Web II
Tehnologii: PHP 8.5, MySQL, PDO, MVC, HTML, CSS

### 1. Scopul lucrarii

In cadrul Commitului 17 am dezvoltat
modulul de monitorizare a termenelor-limita
pentru sarcinile aplicatiei TaskFlow.

Am urmarit identificarea sarcinilor
intarziate, a celor scadente astazi
si a activitatilor cu termene apropiate.

### 2. Validarea datelor

Am implementat clasa DeadlineValidator.

Am realizat verificari pentru:
- Identificatorul sarcinii
- Identificatorul proiectului
- Titlul sarcinii
- Prioritatea
- Termenul-limita
- Starea de finalizare

Am utilizat formatul calendaristic
YYYY-MM-DD si am prevenit prelucrarea
datelor invalide.

### 3. Calcularea termenelor

Am implementat DeadlineAnalyzer.

Am clasificat sarcinile in:
- Intarziate
- Scadente astazi
- Scadente in curand
- Planificate
- Fara termen
- Finalizate

Am calculat numarul de zile ramase
pana la termenul-limita.

Am folosit DateTimeImmutable pentru
operatiile cu date calendaristice.

### 4. Analiza si prioritizarea

Am implementat ordonarea sarcinilor
in functie de starea termenului,
data scadentei si prioritate.

Am pregatit statistici referitoare
la numarul sarcinilor din fiecare categorie.

Am creat o lista speciala pentru
alertele care necesita atentie.

### 5. Integrarea MySQL

Am creat DeadlineDataService pentru
citirea datelor din baza de date.

Am folosit PDO pentru accesarea
tabelelor tasks si a statusurilor.

Am utilizat coloanele:
- id
- project_id
- status_id
- title
- priority
- due_date

Am identificat sarcinile finalizate
pe baza statusului lor.

### 6. Arhitectura MVC

Am creat DeadlineController pentru
gestionarea paginii Deadlines.

Am separat accesul la date,
logica de analiza si prezentarea.

Am adaugat ruta GET /deadlines.

### 7. Interfata grafica

Am implementat o interfata moderna
pentru monitorizarea termenelor.

Am realizat:
- Carduri cu statistici
- Lista alertelor
- Filtrare dupa proiect
- Configurarea intervalului de avertizare
- Legenda statusurilor
- Tabelul sarcinilor analizate
- Buton de acces din pagina Sarcini

Am creat fisiere CSS separate,
compatibile cu designul TaskFlow.

### 8. Securitate

Am restrictionat accesul la pagina
Deadlines pentru administrator.

Am verificat autentificarea
si permisiunile prin componentele
de securitate existente.

Am folosit escaparea valorilor
afisate in HTML pentru prevenirea XSS.

Modulul de monitorizare nu modifica
datele existente in MySQL.

### 9. Testare

Am pregatit teste pentru:
- Validarea datelor
- Detectarea termenelor depasite
- Calcularea zilelor ramase
- Clasificarea sarcinilor
- Sortarea alertelor
- Citirea datelor din MySQL
- Generarea statisticilor
- Protectia accesului
- Afisarea interfetei
- Compatibilitatea modulelor existente

Am verificat Login-ul, Dashboardul,
Proiectele, Sarcinile, Kanbanul,
Pontajul, Dependentele si Rapoartele.

### 10. Rezultatele testarii

Am pregatit capturi reale pentru
documentarea rezultatelor.

Numarul efectiv de teste reusite
si esuate va fi completat conform
rezultatului executiei locale.

### 11. Concluzie

Prin realizarea Commitului 17 am
extins TaskFlow cu monitorizarea
automata a termenelor-limita.

Am consolidat utilizarea PHP 8.5,
DateTimeImmutable, MySQL, PDO,
arhitectura MVC, validarea datelor
si controlul accesului.

Modulul permite identificarea rapida
a activitatilor urgente si contribuie
la organizarea eficienta a proiectelor.
