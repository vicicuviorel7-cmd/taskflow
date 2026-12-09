# TASKFLOW - COMMIT 12
## Gestionarea proiectelor prin operatii CRUD

Autor: Vicicu Viorel
Grupa: IT2501
Disciplina: Programare Web II

### 1. Scopul lucrarii

Am implementat gestionarea proiectelor prin
operatiile CRUD: creare, citire, actualizare
si stergere.

Am utilizat PHP 8.5, PDO si arhitectura MVC.

### 2. Validarea datelor

Am creat clasa ProjectValidator pentru a
verifica informatiile introduse in formulare.

Am validat numele, descrierea, echipa,
proprietarul, statusul, prioritatea
si datele calendaristice ale proiectelor.

### 3. Nivelul Service

Am implementat ProjectManagementService
pentru gestionarea logicii operatiilor CRUD.

Am separat verificarea permisiunilor de
interfata si de accesul la baza de date.

### 4. Controller MVC

Am implementat ProjectManagementController,
cu metode dedicate pentru:
- Afisarea formularului de creare
- Salvarea proiectelor
- Afisarea formularului de editare
- Actualizarea proiectelor
- Stergerea proiectelor

### 5. Interfata grafica

Am realizat formulare HTML cu design modern,
responsive si compatibil cu Dark Mode.

Am adaugat butoane pentru creare, editare,
vizualizare si stergere.

Am implementat mesaje de succes si eroare
utilizand sesiuni PHP.

### 6. Securitate

Am utilizat tokenuri CSRF pentru formularele
care modifica datele.

Am verificat autentificarea si permisiunile
utilizatorilor inainte de operatiile CRUD.

Am utilizat interogari parametrizate prin PDO.

Am pastrat restrictii pentru stergerea
proiectelor care contin sarcini.

### 7. Testare

Am pregatit teste pentru:
- Validarea datelor
- Existenta claselor si metodelor
- Configurarea rutelor
- Protectia CSRF
- Crearea proiectelor
- Citirea proiectelor
- Modificarea proiectelor
- Stergerea proiectelor
- Anularea tranzactiilor prin ROLLBACK

Am verificat separat functionarea Login-ului
si a Dashboardului.

### 8. Rezultate

Am extins aplicatia TaskFlow cu un modul
de gestionare a proiectelor, utilizand
structura MVC si nivelul Repository.

Capturile reale si rezultatele obtinute
local sunt pastrate in docs/images.

### 9. Concluzie

Prin realizarea acestui commit am integrat
operatiile CRUD in interfata TaskFlow.

Am consolidat separarea dintre validare,
logica de afaceri, persistenta datelor
si prezentarea vizuala a aplicatiei.
