# TaskFlow – Conexiunea PDO și implementarea entităților

## Date generale

- Universitatea: Universitatea de Stat „B.P. Hasdeu” din Cahul
- Disciplina: Programare Web II
- Student: Vicicu Viorel
- Grupa: IT2501
- Varianta: 15
- Proiect: TaskFlow – Management de proiecte și pontaj
- Tehnologii: PHP 8.5, MySQL, PDO, Composer
- Etapa: Commit 8

---

## 1. Scopul etapei

În cadrul acestei etape am urmărit implementarea unui nivel
de conectare la baza de date prin intermediul extensiei PDO
și realizarea entităților principale ale aplicației TaskFlow.

Am utilizat principiile programării orientate pe obiecte
pentru a organiza datele și regulile de validare în clase
independente și reutilizabile.

Am pregătit astfel baza necesară implementării ulterioare
a șablonului Repository și a arhitecturii MVC.

## 2. Obiectivele realizate

În cadrul commitului 8 am urmărit următoarele obiective:

- Am configurat conexiunea la baza de date MySQL.
- Am implementat clasa Database.
- Am utilizat extensia PDO.
- Am utilizat autoloading-ul Composer conform PSR-4.
- Am implementat opt entități principale.
- Am utilizat tipizarea strictă a datelor.
- Am implementat validarea proprietăților.
- Am utilizat proprietăți readonly pentru identificatori.
- Am realizat maparea rândurilor din MySQL în obiecte.
- Am implementat serializarea obiectelor în JSON.
- Am realizat teste pentru conexiune și entități.
- Am verificat relațiile dintre datele demonstrative.

## 3. Tehnologiile utilizate

| Tehnologie | Rol |
|---|---|
| PHP 8.5 | Limbajul de programare |
| MySQL / MariaDB | Gestionarea bazei de date |
| PDO | Accesul la baza de date |
| Composer | Autoloading și gestionarea dependențelor |
| PSR-4 | Organizarea și încărcarea claselor |
| XAMPP | Mediul local de dezvoltare |
| Visual Studio Code | Editorul de cod |
| Git | Controlul versiunilor |
| GitHub | Stocarea proiectului |

Am utilizat PHP fără framework-uri externe, pentru a înțelege
modul de funcționare al componentelor aplicației.

## 4. Structura fișierelor implementate

    taskflow/
    ├── config/
    │   └── database.php
    ├── src/
    │   ├── Database/
    │   │   └── Database.php
    │   └── Entity/
    │       ├── User.php
    │       ├── Role.php
    │       ├── Team.php
    │       ├── Project.php
    │       ├── Task.php
    │       ├── TaskStatus.php
    │       ├── TaskDependency.php
    │       └── TimeEntry.php
    ├── tests/
    │   ├── database_test.php
    │   └── entities_test.php
    ├── docs/
    │   ├── images/
    │   └── entities.md
    └── composer.json

Am separat configurarea, conexiunea la baza de date,
entitățile, testele și documentația în directoare distincte.

![Structura fișierelor](images/commit8_file_structure.png)

## 5. Configurarea conexiunii la baza de date

Am creat fișierul config/database.php, în care am centralizat
parametrii necesari conectării la baza de date.

Parametrii utilizați în mediul local sunt:

| Parametru | Valoare |
|---|---|
| Driver | mysql |
| Host | 127.0.0.1 |
| Port | 3306 |
| Baza de date | taskflow |
| Codificare | utf8mb4 |

Am permis configurarea parametrilor prin variabile de mediu:

- DB_HOST
- DB_PORT
- DB_DATABASE
- DB_USERNAME
- DB_PASSWORD

Am utilizat următoarele opțiuni PDO:

- PDO::ATTR_ERRMODE
- PDO::ERRMODE_EXCEPTION
- PDO::ATTR_DEFAULT_FETCH_MODE
- PDO::FETCH_ASSOC
- PDO::ATTR_EMULATE_PREPARES
- PDO::ATTR_PERSISTENT

Am dezactivat emularea interogărilor parametrizate și
conexiunile persistente.

Contul root fără parolă este utilizat exclusiv în mediul
local de dezvoltare. Pentru producție este necesar un cont
dedicat, cu privilegii limitate și parolă securizată.

![Configurarea bazei de date](images/commit8_database_config.png)

![Validarea configurării](images/commit8_config_validation.png)

## 6. Implementarea clasei Database

Am implementat clasa Database în directorul src/Database.

Am utilizat namespace-ul TaskFlow\Database și am definit
o proprietate statică pentru păstrarea conexiunii PDO.

Metodele implementate sunt:

| Metodă | Descriere |
|---|---|
| getConnection() | Returnează conexiunea PDO |
| isConnected() | Verifică funcționarea conexiunii |
| disconnect() | Elimină referința statică la conexiune |

Am implementat reutilizarea conexiunii pentru a evita
crearea inutilă a mai multor obiecte PDO.

Am utilizat tratarea excepțiilor pentru gestionarea
erorilor de conectare.

Am separat mesajele tehnice de mesajele destinate
utilizatorului.

![Conexiunea PDO](images/commit8_pdo_connection.png)

## 7. Testarea conexiunii PDO

Am creat fișierul tests/database_test.php pentru verificarea
conexiunii și a datelor existente în baza de date.

Am verificat:

- Crearea obiectului PDO.
- Funcționarea conexiunii.
- Reutilizarea conexiunii.
- Selectarea bazei de date taskflow.
- Utilizarea driverului mysql.
- Configurarea modului de tratare a erorilor.
- Utilizarea interogărilor parametrizate native.
- Existența celor 16 tabele, inclusiv migrations.
- Existența datelor demonstrative.
- Citirea utilizatorilor.
- Citirea proiectelor.
- Calcularea timpului lucrat.
- Pornirea unei tranzacții.
- Anularea unei tranzacții.
- Reconectarea la baza de date.

Am prevăzut 15 verificări pentru conexiunea PDO.

![Testarea PDO](images/commit8_database_test_result.png)

## 8. Implementarea entităților

Am implementat opt entități principale, utilizând
namespace-ul TaskFlow\Entity.

Pentru organizarea claselor am utilizat:

- declare(strict_types=1);
- Proprietăți private.
- Constructor property promotion.
- Proprietăți readonly pentru identificatori, unde există.
- Metode getter și setter.
- Constante de clasă.
- Validarea datelor.
- Excepții de tip InvalidArgumentException.
- Interfața JsonSerializable.
- Metodele fromArray(), toArray() și jsonSerialize().

Am separat reprezentarea obiectelor de interogările SQL.
Entitățile nu execută direct operații CRUD.

## 8.1. Entitatea User

Am implementat clasa User pentru reprezentarea
utilizatorilor aplicației TaskFlow.

Tabelul asociat: users.

Proprietățile principale sunt:

| Proprietate | Tip |
|---|---|
| id | int sau null |
| name | string |
| email | string |
| passwordHash | string |
| isActive | bool |
| createdAt | string sau null |
| updatedAt | string sau null |

Am implementat validarea numelui și a adresei de email.

Am utilizat password_hash() pentru generarea hashului
parolei și password_verify() pentru verificarea acesteia.

Am implementat activarea și dezactivarea conturilor.

Metode importante:

- getName()
- setName()
- getEmail()
- setEmail()
- setPassword()
- verifyPassword()
- activate()
- deactivate()
- isActive()
- getStatus()

Am exclus hashul parolei din reprezentarea publică
a obiectului și din serializarea JSON.

Am prevăzut 13 teste pentru această entitate.

![Entitatea User](images/commit8_user_entity.png)

![Testarea User](images/commit8_user_test.png)

## 8.2. Entitatea Role

Am implementat clasa Role pentru reprezentarea rolurilor
utilizatorilor din cadrul aplicației.

Tabelul asociat: roles.

Am definit trei roluri:

| Rol | Descriere |
|---|---|
| admin | Administrator |
| manager | Manager |
| member | Membru |

Proprietățile principale sunt:

- id
- name
- description

Am implementat validarea rolurilor și am utilizat constante
pentru reprezentarea valorilor permise.

Metode importante:

- getName()
- setName()
- getLabel()
- isAdmin()
- isManager()
- isMember()
- getAllowedRoles()

Am pregătit această entitate pentru implementarea
ulterioară a controlului accesului bazat pe roluri.

Am prevăzut 13 teste pentru entitatea Role.

![Entitatea Role](images/commit8_role_entity.png)

![Testarea Role](images/commit8_role_test.png)

## 8.3. Entitatea Team

Am implementat clasa Team pentru gestionarea informațiilor
despre echipele de lucru.

Tabelul asociat: teams.

Proprietățile principale sunt:

- id
- name
- description
- createdBy
- createdAt
- updatedAt

Am implementat validarea denumirii echipei și a
identificatorului utilizatorului care a creat echipa.

Metode importante:

- getName()
- setName()
- getDescription()
- setDescription()
- getCreatedBy()
- setCreatedBy()
- isCreatedBy()
- hasDescription()

Am verificat și relațiile dintre utilizatori și echipe
prin intermediul tabelului team_members.

Am prevăzut 14 teste pentru entitatea Team.

![Entitatea Team](images/commit8_team_entity.png)

![Testarea Team](images/commit8_team_test.png)

## 8.4. Entitatea Project

Am implementat clasa Project pentru reprezentarea
proiectelor gestionate în aplicația TaskFlow.

Tabelul asociat: projects.

Proprietățile principale sunt:

- id
- teamId
- ownerId
- name
- description
- status
- priority
- startDate
- endDate
- createdAt
- updatedAt

Am implementat validarea identificatorilor, denumirii,
priorității, stării și perioadei proiectului.

Stările definite la nivelul clasei sunt:

- planned
- in_progress
- completed
- on_hold
- cancelled

Prioritățile definite la nivelul clasei sunt:

- low
- medium
- high
- urgent

Înaintea implementării operațiilor de scriere prin
Repository voi verifica dacă toate aceste valori sunt
acceptate și de schema bazei de date.

Metode importante:

- start()
- complete()
- isPlanned()
- isInProgress()
- isCompleted()
- getStatusLabel()
- getPriorityLabel()
- setDates()
- getDurationDays()
- isOverdue()

Am implementat calcularea duratei ca diferență în zile
calendaristice între data inițială și data finală.

Am prevăzut 20 de teste pentru entitatea Project.

![Entitatea Project](images/commit8_project_entity.png)

![Testarea Project](images/commit8_project_test.png)

## 8.5. Entitatea Task

Am implementat clasa Task pentru reprezentarea
sarcinilor asociate proiectelor.

Tabelul asociat: tasks.

Proprietățile principale sunt:

- id
- projectId
- assignedTo
- statusId
- title
- description
- priority
- estimatedHours
- durationDays
- position
- createdAt
- updatedAt

Am implementat atribuirea și eliminarea responsabilului
unei sarcini.

Am validat titlul, prioritatea, durata și numărul
de ore estimate.

Am utilizat proprietatea position pentru organizarea
ulterioară a sarcinilor în interfața Kanban.

Metode importante:

- assignTo()
- unassign()
- isAssigned()
- isAssignedTo()
- setStatusId()
- getPriorityLabel()
- isHighPriority()
- getEstimatedHours()
- getEstimatedMinutes()
- getDurationDays()
- setPosition()

Am pregătit proprietatea durationDays pentru calcularea
ulterioară a drumului critic.

Am prevăzut 25 de teste pentru entitatea Task.

![Entitatea Task](images/commit8_task_entity.png)

![Testarea Task](images/commit8_task_test.png)

## 8.6. Entitatea TaskStatus

Am implementat clasa TaskStatus pentru reprezentarea
stărilor sarcinilor.

Tabelul asociat: task_statuses.

Proprietățile principale sunt:

- id
- name
- label
- color
- position

Am definit următoarele stări:

| Identificator | Denumire |
|---|---|
| todo | De realizat |
| in_progress | În lucru |
| review | În verificare |
| done | Finalizat |

Am implementat validarea denumirilor, culorilor HEX
și pozițiilor.

Metode importante:

- isTodo()
- isInProgress()
- isReview()
- isDone()
- isFinal()
- getColor()
- setColor()
- getPosition()
- setPosition()

Am pregătit această entitate pentru organizarea
sarcinilor în coloanele modulului Kanban.

Am prevăzut 20 de teste pentru entitatea TaskStatus.

![Entitatea TaskStatus](images/commit8_taskstatus_entity.png)

![Testarea TaskStatus](images/commit8_taskstatus_test.png)

## 8.7. Entitatea TaskDependency

Am implementat clasa TaskDependency pentru reprezentarea
dependențelor dintre sarcini.

Tabelul asociat: task_dependencies.

Proprietățile principale sunt:

- taskId
- dependsOnTaskId

Am reprezentat dependența prin perechea identificatorilor
celor două sarcini.

Am implementat validarea identificatorilor și am împiedicat
crearea unei dependențe a sarcinii față de ea însăși.

Metode importante:

- getTaskId()
- getDependsOnTaskId()
- setDependency()
- involvesTask()
- isDependencyOf()
- dependsOn()
- equals()
- isReverseOf()
- getKey()
- getDescription()

Am pregătit această entitate pentru implementarea
ulterioară a metodei drumului critic CPM.

Detectarea ciclurilor complexe și verificarea apartenenței
sarcinilor la același proiect vor fi realizate ulterior
la nivelul serviciilor aplicației.

Am prevăzut 20 de teste pentru entitatea TaskDependency.

![Entitatea TaskDependency](images/commit8_dependency_entity.png)

![Testarea TaskDependency](images/commit8_dependency_test.png)

## 8.8. Entitatea TimeEntry

Am implementat clasa TimeEntry pentru gestionarea
înregistrărilor de pontaj.

Tabelul asociat: time_entries.

Proprietățile principale sunt:

- id
- taskId
- userId
- workDate
- minutesWorked
- description
- createdAt
- updatedAt

Am implementat validarea datei calendaristice și a
identificatorilor utilizați.

Am stabilit o limită de la 1 la 1440 de minute pentru
fiecare înregistrare individuală de pontaj.

Am implementat conversia minutelor în ore și formatarea
duratei într-un format ușor de citit.

Metode importante:

- getMinutesWorked()
- setMinutesWorked()
- getHoursWorked()
- getFormattedDuration()
- getWorkDate()
- setWorkDate()
- belongsToUser()
- belongsToTask()
- hasDescription()

Am pregătit această entitate pentru realizarea rapoartelor
de pontaj și compararea timpului estimat cu cel efectiv.

Verificarea limitei cumulate zilnice va fi implementată
ulterior la nivelul serviciului de pontaj.

Am prevăzut 20 de teste pentru entitatea TimeEntry.

![Entitatea TimeEntry](images/commit8_timeentry_entity.png)

![Testarea TimeEntry](images/commit8_timeentry_test.png)

## 9. Relațiile dintre entități

Am modelat entitățile în conformitate cu relațiile
principale ale bazei de date.

| Entitate sursă | Entitate asociată | Relație |
|---|---|---|
| User | Role | Many-to-Many |
| User | Team | Many-to-Many |
| User | Team creată | One-to-Many |
| Team | Project | One-to-Many |
| User | Project deținut | One-to-Many |
| Project | Task | One-to-Many |
| User | Task atribuită | One-to-Many |
| TaskStatus | Task | One-to-Many |
| Task | TaskDependency | One-to-Many |
| Task | TimeEntry | One-to-Many |
| User | TimeEntry | One-to-Many |

Am utilizat identificatori pentru reprezentarea relațiilor
dintre obiecte.

Încărcarea și salvarea entităților asociate vor fi
implementate ulterior prin clasele Repository.

## 10. Maparea datelor

Am implementat metoda statică fromArray() pentru
transformarea unui rând din baza de date într-un obiect.

Am implementat metoda toArray() pentru transformarea
proprietăților obiectului într-un tablou asociativ.

Am utilizat metoda jsonSerialize() pentru reprezentarea
obiectelor în format JSON.

Fluxul de prelucrare este:

    MySQL
      |
      v
    PDO
      |
      v
    Tablou asociativ
      |
      v
    fromArray()
      |
      v
    Obiect PHP
      |
      v
    toArray() / jsonSerialize()

Am urmărit separarea datelor de logica de prezentare.

## 11. Validarea și securitatea datelor

Am implementat următoarele mecanisme:

- Tipizarea strictă a datelor.
- Validarea adreselor de email.
- Generarea hashurilor pentru parole.
- Verificarea parolelor.
- Excluderea hashurilor din serializarea JSON.
- Validarea identificatorilor.
- Validarea datelor calendaristice.
- Validarea priorităților.
- Validarea stărilor.
- Validarea culorilor HEX.
- Respingerea duratelor negative sau nule, unde este cazul.
- Respingerea autodependențelor.
- Tratarea excepțiilor.

Am utilizat PDO cu suport pentru interogări parametrizate.

Aceste măsuri reprezintă o parte a securității aplicației.
Autentificarea completă, autorizarea, protecția CSRF
și escaparea conținutului HTML vor fi abordate în
etapele corespunzătoare ale proiectului.

## 12. Testarea entităților

Am centralizat verificările în fișierul:

    tests/entities_test.php

Am implementat funcții auxiliare pentru verificarea
condițiilor, tratarea excepțiilor și serializarea JSON.

Distribuția testelor planificate este:

| Entitate | Număr de teste |
|---|---:|
| User | 13 |
| Role | 13 |
| Team | 14 |
| Project | 20 |
| Task | 25 |
| TaskStatus | 20 |
| TaskDependency | 20 |
| TimeEntry | 20 |
| Total | 145 |

Am urmărit verificarea atât a datelor valide,
cât și a datelor invalide.

Testele citesc informațiile demonstrative din MySQL,
iar modificările obiectelor sunt efectuate în memorie.

Pentru executarea testelor utilizez comenzile:

    php tests/database_test.php
    php tests/entities_test.php

Criteriile de acceptare sunt:

- 15 verificări PDO reușite.
- 145 de verificări ale entităților reușite.
- 0 teste eșuate.
- Cod de ieșire 0.

Rezultatele efective sunt documentate prin capturile
reale realizate în terminal.

![Rezultatul testelor entităților](images/commit8_timeentry_test.png)

## 13. Datele demonstrative

Am utilizat datele demonstrative introduse în commitul 7.

| Componentă | Număr de înregistrări |
|---|---:|
| Utilizatori | 2 |
| Roluri | 3 |
| Echipe | 2 |
| Proiecte | 3 |
| Sarcini | 6 |
| Stări ale sarcinilor | 4 |
| Dependențe | 4 |
| Înregistrări de pontaj | 4 |

Am utilizat aceste date pentru verificarea mapării
rândurilor în obiecte PHP și a relațiilor dintre entități.

## 14. Statistica Kanban

Am verificat distribuția sarcinilor pe stări.

| Stare | Număr de sarcini |
|---|---:|
| De realizat | 2 |
| În lucru | 1 |
| În verificare | 0 |
| Finalizat | 3 |
| Total | 6 |

Am calculat progresul general al sarcinilor demonstrative:

    Progres = (3 / 6) * 100 = 50%

Am obținut astfel un progres general de 50%,
calculat în funcție de numărul sarcinilor finalizate.

![Statistica Kanban](images/commit8_taskstatus_kanban.png)

## 15. Dependențele și drumul critic

Am analizat dependențele dintre sarcinile proiectului
demonstrativ TaskFlow Web.

| Cod | Sarcină | Durată | Predecesori |
|---|---|---:|---|
| A | Analiza cerințelor | 3 zile | - |
| B | Design interfață | 2 zile | A |
| C | Baza de date | 4 zile | A |
| D | Testarea aplicației | 1 zi | B, C |

Am identificat două trasee:

    A -> B -> D = 3 + 2 + 1 = 6 zile

    A -> C -> D = 3 + 4 + 1 = 8 zile

Am identificat traseul critic A -> C -> D,
cu o durată totală de 8 zile.

Am determinat că sarcina B are o rezervă de 2 zile,
în condițiile modelului demonstrativ analizat.

Calculul a fost realizat pe baza datelor demonstrative.
Algoritmul CPM automat va fi implementat ulterior.

![Dependențele dintre sarcini](images/commit8_dependency_relations.png)

## 16. Raportul de pontaj

Am analizat timpul efectiv înregistrat de utilizatori.

| Utilizator | Minute | Ore |
|---|---:|---:|
| Vicicu Viorel | 420 | 7 |
| Iurasco Carmen | 180 | 3 |
| Total | 600 | 10 |

Am comparat timpul estimat cu timpul efectiv:

| Indicator | Valoare |
|---|---:|
| Ore estimate | 48 |
| Ore efective | 10 |
| Diferență | 38 |
| Raport efectiv / estimat | 20,83% |

Am calculat diferența dintre timpul estimat și timpul
înregistrat.

Această diferență nu reprezintă obligatoriu timpul
rămas până la finalizarea proiectelor.

![Raportul de pontaj](images/commit8_timeentry_report.png)

![Statistica generală](images/commit8_timeentry_statistics.png)

## 17. Probleme întâmpinate și soluții

În timpul implementării am întâmpinat o problemă
legată de încărcarea automată a clasei Database.

Inițial am utilizat namespace-ul App\Database,
care nu corespundea configurării Composer.

Am verificat fișierul composer.json și am identificat
namespace-ul corect: TaskFlow.

Am modificat namespace-ul clasei Database în
TaskFlow\Database și am regenerat autoloaderul.

Am utilizat comanda:

    composer dump-autoload

Am verificat existența clasei și funcționarea
conexiunii PDO.

Am verificat, de asemenea, sintaxa fișierelor PHP
prin intermediul comenzii php -l.

Prin aceste verificări am urmărit eliminarea erorilor
de sintaxă și de încărcare a claselor.

## 18. Rezultatele etapei

În cadrul acestei etape am implementat:

- Un fișier centralizat de configurare a bazei de date.
- O clasă pentru gestionarea conexiunii PDO.
- Opt entități principale.
- Două fișiere de testare.
- Metode de validare a datelor.
- Maparea rândurilor din baza de date în obiecte.
- Serializarea obiectelor în JSON.
- Documentarea componentelor implementate.

Am pregătit un total de 160 de verificări:

- 15 verificări pentru conexiunea PDO.
- 145 de verificări pentru entități.

Am pregătit structura necesară continuării dezvoltării
aplicației prin implementarea șablonului Repository.

## 19. Concluzie

În urma realizării acestei etape am consolidat
cunoștințele privind programarea orientată pe obiecte
în PHP și accesul la bazele de date prin PDO.

Am învățat să organizez clasele conform standardului
PSR-4 și să utilizez Composer pentru încărcarea
automată a acestora.

Am implementat entitățile principale ale aplicației
TaskFlow și am separat reprezentarea datelor de
nivelul de acces la baza de date.

Am realizat metode de validare și testare pentru
a verifica funcționarea componentelor implementate.

Consider că această etapă reprezintă o bază importantă
pentru dezvoltarea unei aplicații web organizate,
ușor de întreținut și extensibile.

În etapa următoare voi implementa clasele Repository
pentru efectuarea operațiilor CRUD și gestionarea
entităților prin intermediul bazei de date.

---

Autor: Vicicu Viorel

Grupa: IT2501

Proiect: TaskFlow – Management de proiecte și pontaj

Cahul, 2026
