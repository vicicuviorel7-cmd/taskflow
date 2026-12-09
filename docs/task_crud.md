# TASKFLOW - COMMIT 13
## Gestionarea sarcinilor prin operatii CRUD

Autor: Vicicu Viorel
Grupa: IT2501
Disciplina: Programare Web II
Tehnologie: PHP 8.5, PDO, MySQL, MVC

### 1. Scopul lucrarii

In cadrul Commitului 13 am extins aplicatia
TaskFlow prin implementarea operatiilor CRUD
pentru gestionarea sarcinilor proiectelor.

Am urmarit pastrarea arhitecturii MVC,
separarea logicii aplicatiei si aplicarea
masurilor de securitate implementate anterior.

### 2. Validarea datelor

Am creat clasa TaskValidator pentru
verificarea datelor introduse de utilizator.

Am validat:
- Titlul sarcinii
- Descrierea
- Proiectul asociat
- Responsabilul
- Statusul
- Prioritatea
- Orele estimate
- Durata in zile
- Pozitia sarcinii

Am stabilit limite pentru valorile numerice
si pentru lungimea campurilor text.

### 3. Nivelul Service

Am implementat TaskManagementService
pentru separarea logicii de afaceri
de controller si de nivelul Repository.

Am adaugat operatiile:
- create()
- update()
- delete()
- findForEdit()

Am inclus verificari ale proiectelor,
statusurilor, utilizatorilor si permisiunilor.

### 4. Controller MVC

Am creat TaskManagementController.

Acesta contine metodele:
- create()
- store()
- edit()
- update()
- destroy()

Am folosit formulare HTTP POST pentru
operatiile care modifica baza de date.

### 5. Interfata grafica

Am creat formularul pentru adaugarea
si modificarea sarcinilor.

Am implementat un design modern,
responsive si compatibil cu tema TaskFlow.

Am adaugat butoane pentru:
- Crearea sarcinilor
- Editarea sarcinilor
- Stergerea sarcinilor

Am pastrat modulele Login, Dashboard,
Proiecte si Kanban.

### 6. Securitatea aplicatiei

Am implementat verificarea permisiunilor
inainte de operatiile asupra sarcinilor.

Am protejat formularele cu tokenuri CSRF.

Am pastrat verificarile de autentificare
si restrictiile de acces ale aplicatiei.

Datele afisate in interfata sunt escapate
pentru reducerea riscului de XSS.

### 7. Testarea functionala

Am pregatit teste pentru:
- Validarea datelor
- Existenta claselor si metodelor
- Inregistrarea rutelor
- Accesul la formulare
- Protectia CSRF
- Crearea unei sarcini
- Citirea sarcinii
- Modificarea sarcinii
- Stergerea sarcinii
- Anularea tranzactiei prin ROLLBACK

Am verificat separat modulele dezvoltate
in commiturile precedente.

### 8. Rezultatele testarii

Rezultatele efective sunt documentate
prin capturile salvate in docs/images.

Numarul testelor reusite si al testelor
esuate trebuie preluat din executia
reala de pe calculatorul local.

### 9. Concluzie

Prin acest commit am completat modulul
de gestionare a sarcinilor din TaskFlow.

Am consolidat utilizarea arhitecturii MVC,
validarea datelor, controlul accesului,
protectia CSRF si testarea aplicatiei.

Am pregatit modulul pentru dezvoltarea
functionalitatilor urmatoare.
