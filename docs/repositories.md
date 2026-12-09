# TaskFlow - Nivelul de acces la date

## Autor

Vicicu Viorel
Grupa IT2501
Disciplina: Programare Web II

## Scopul implementarii

Am implementat nivelul de acces la date utilizand
sablonul Repository, PHP 8.5 si extensia PDO.

Am separat interogarile SQL de entitatile aplicatiei
pentru a obtine o arhitectura modulara si reutilizabila.

## Clase implementate

- RepositoryInterface
- AbstractRepository
- UserRepository
- RoleRepository
- TeamRepository
- ProjectRepository
- TaskRepository
- TaskStatusRepository
- TaskDependencyRepository
- TimeEntryRepository
- StatisticsRepository
- FilterRepository
- TransactionManager

## Functionalitati

Am implementat operatiile CRUD pentru entitatile
principale ale aplicatiei TaskFlow.

Am realizat cautarea, filtrarea, sortarea si paginarea
rezultatelor obtinute din baza de date.

Am implementat gestionarea utilizatorilor, rolurilor,
echipelor, proiectelor, sarcinilor si pontajelor.

Am pregatit statisticile necesare dashboardului
si datele necesare calculului drumului critic.

## Securitate

Am utilizat interogari parametrizate PDO pentru
a preveni injectiile SQL in valorile transmise.

Am validat coloanele utilizate pentru sortare
si parametrii de paginare.

Am implementat verificarea dependentelor circulare
si protectia unor inregistrari impotriva stergerii.

## Tranzactii

Am implementat TransactionManager pentru gestionarea
operatiilor BEGIN, COMMIT si ROLLBACK.

Am pregatit teste CRUD executate in tranzactii,
astfel incat datele temporare sa fie eliminate.

## Testare

Fisierul tests/repositories_test.php contine
teste pentru citire, creare, actualizare, stergere,
filtrare, paginare si rollback.

Comanda de testare:

    php tests/repositories_test.php

## Concluzie

Prin implementarea nivelului Repository am separat
logica de acces la date de restul aplicatiei.

Aceasta structura pregateste proiectul TaskFlow
pentru implementarea arhitecturii MVC.