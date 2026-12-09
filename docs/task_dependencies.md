# TASKFLOW - COMMIT 15
## Gestionarea dependentelor dintre sarcini

Autor: Vicicu Viorel
Grupa: IT2501
Disciplina: Programare Web II
Tehnologii: PHP 8.5, PDO, MySQL, MVC

### 1. Scopul lucrarii

In cadrul Commitului 15 am dezvoltat
modulul de gestionare a dependentelor
dintre sarcinile aplicatiei TaskFlow.

Am urmarit stabilirea ordinii corecte
de executare a activitatilor si prevenirea
dependentelor circulare.

### 2. Validarea dependentelor

Am creat TaskDependencyValidator.

Am implementat verificarea
identificatorilor sarcinilor si am
prevenit autodependenta.

### 3. Analiza grafului

Am implementat clasa DependencyGraph
pentru reprezentarea relatiilor dintre
sarcini sub forma unui graf orientat.

Am adaugat:
- Detectarea dependentelor circulare
- Prevenirea relatiilor duplicate
- Adaugarea relatiilor
- Eliminarea relatiilor
- Identificarea sarcinilor predecesoare
- Sortarea topologica

### 4. Logica de afaceri

Am creat TaskDependencyService pentru
analiza dependentelor si verificarea
conditiilor necesare inceperii sarcinilor.

Am implementat identificarea sarcinilor
care blocheaza o activitate.

### 5. Integrarea cu MySQL

Am creat TaskDependencyManagementService
pentru citirea si modificarea dependentelor.

Am utilizat PDO si interogari parametrizate.

Am verificat existenta sarcinilor si
apartenenenta acestora la acelasi proiect.

Am folosit tranzactii pentru operatiile
asupra bazei de date.

### 6. Arhitectura MVC

Am creat TaskDependencyManagementController.

Acesta permite:
- Afisarea dependentelor
- Adaugarea unei dependente
- Eliminarea unei dependente

Am pastrat separarea dintre Controller,
Service, Domain si prezentare.

### 7. Interfata grafica

Am realizat o pagina dedicata
gestionarii dependentelor.

Am implementat:
- Formularul de adaugare
- Lista dependentelor existente
- Butonul de eliminare
- Mesaje de succes si eroare
- Confirmarea operatiilor de stergere
- Butonul de acces din modulul Sarcini

Am utilizat un design responsive,
compatibil cu tema aplicatiei.

### 8. Securitate

Am protejat operatiile de modificare
prin autentificare si verificarea
rolului de administrator.

Am utilizat tokenuri CSRF.

Am verificat datele de intrare si am
utilizat interogari parametrizate PDO.

Am escapat datele afisate in paginile HTML.

### 9. Testare

Am pregatit teste pentru:
- Validarea identificatorilor
- Detectarea ciclurilor directe
- Detectarea ciclurilor indirecte
- Prevenirea dependentelor duplicate
- Sortarea topologica
- Conexiunea cu MySQL
- Protectia CSRF
- Permisiunile de acces
- Adaugarea dependentelor
- Eliminarea dependentelor
- ROLLBACK

Am verificat si functionarea modulelor
implementate in commiturile precedente.

### 10. Rezultate

Rezultatele efective ale testarii
sunt documentate prin capturile reale
salvate in docs/images.

Numarul de teste reusite si esuate
este preluat din executia locala.

### 11. Concluzie

Prin Commitul 15 am extins aplicatia
TaskFlow cu functionalitati pentru
planificarea ordinii sarcinilor.

Am aplicat concepte de grafuri,
sortare topologica, validare,
programare orientata pe obiecte,
tranzactii PDO si securitate web.

Am pastrat compatibilitatea cu
modulele dezvoltate anterior.
