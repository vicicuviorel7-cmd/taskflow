# TaskFlow - Management de proiecte si pontaj

## Proiect final - Programare Web II

**Student:** Vicicu Viorel
**Grupa:** IT2501
**Universitate:** Universitatea de Stat
"B.P. Hasdeu" din Cahul

## Descriere

TaskFlow este o aplicatie web dezvoltata in
PHP pentru gestionarea proiectelor, sarcinilor
si timpului de lucru.

Aplicatia utilizeaza arhitectura MVC,
baza de date MySQL si Composer.

## Tehnologii utilizate

- PHP 8.5+
- MySQL / MariaDB
- PDO
- Composer
- HTML5, CSS3, JavaScript
- Git si GitHub

## Module

1. Autentificare
2. Dashboard
3. Proiecte CRUD
4. Sarcini CRUD
5. Kanban
6. Pontaj
7. Dependente intre sarcini
8. Rapoarte si export CSV
9. Deadlines si alerte
10. Activity Log si audit MySQL

## Cerinte

- PHP 8.5 sau mai nou
- Composer instalat
- MySQL / MariaDB pornit
- Extensia PDO MySQL activata
- Acces la terminal PowerShell sau CMD

## Instalare

### 1. Deschiderea proiectului

In Windows, proiectul poate fi copiat in:

C:\xampp\htdocs\taskflow

### 2. Deschiderea terminalului

cd C:\xampp\htdocs\taskflow

### 3. Instalarea dependentelor

composer install

### 4. Configurarea bazei de date

Se configureaza conexiunea MySQL folosind
mecanismul de configurare existent in proiect.

Inainte de prima pornire trebuie instalata
schema bazei de date TaskFlow si create
datele initiale necesare aplicatiei.

Fisierul de configurare si procedura exacta
depind de structura versiunii predate.

Nu se publica parole sau fisiere .env reale.

### 5. Configurarea auditului

Dupa ce schema principala este instalata
si conexiunea MySQL functioneaza:

php scripts/commit18_migrate.php
php scripts/commit18_install_triggers.php

Aceste scripturi creeaza tabela audit_events
si triggerele MySQL necesare.

Nu se executa pe o baza de productie
fara verificari si backup.

### 6. Pornirea site-ului

php -S 127.0.0.1:8000 -t public router.php

### 7. Accesarea aplicatiei

http://127.0.0.1:8000/login

Dupa autentificare, utilizatorul poate
accesa modulele permise rolului sau.

## Verificarea proiectului

php tests/commit20_readiness_test.php

php tests/commit20_final_test.php

Testele de regresie trebuie rulate pe
o baza de date locala de dezvoltare.

## Structura proiectului

src/       - Clasele aplicatiei
config/    - Configurare si rute
public/    - Front controller si resurse
templates/ - Interfata grafica
tests/     - Teste automate
scripts/   - Scripturi de instalare
docs/      - Documentatia proiectului

## Securitate

Proiectul contine mecanisme de autentificare,
control al accesului, validare a datelor si
teste privind securitatea aplicatiei.

Clasele de politica HTTP introduse in Commitul
19 sunt componente independente de verificare.
Prezenta lor nu garanteaza activarea tuturor
antetelor in raspunsurile serverului.

## GitHub

Proiectul este dezvoltat incremental in
20 de commituri.

## Observatie

Pentru rularea pe alt calculator este necesara
configurarea unei baze MySQL compatibile si
initializarea datelor aplicatiei.

Baza de date locala si fisierele cu parole
nu sunt incluse automat in repository.
