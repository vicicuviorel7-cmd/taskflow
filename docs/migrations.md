# TaskFlow – Migrări și date demonstrative

## Informații generale

- Autor: Vicicu Viorel
- Grupa: IT2501
- Disciplina: Programare Web II
- Proiect: TaskFlow – Management de proiecte și pontaj
- Etapa: Commit 7
- Tehnologii: PHP 8.2, PDO, MySQL/MariaDB, SQL, Git
- Anul: 2026

---

## 1. Scopul etapei

În cadrul acestei etape mi-am propus să implementez
un sistem de gestionare a migrărilor bazei de date
și de populare automată cu date demonstrative.

Am urmărit organizarea structurii bazei de date,
automatizarea instalării și verificarea relațiilor
dintre entitățile aplicației TaskFlow.

## 2. Obiectivele etapei

În cadrul acestei etape am urmărit:

- Implementarea sistemului de migrări.
- Automatizarea inițializării bazei de date.
- Crearea unui Seeder pentru date demonstrative.
- Verificarea relațiilor dintre tabele.
- Verificarea utilizatorilor și a rolurilor.
- Verificarea proiectelor și a sarcinilor.
- Verificarea sistemului Kanban.
- Calcularea drumului critic prin metoda CPM.
- Verificarea sistemului de pontaj.
- Prevenirea duplicării datelor demonstrative.
- Protejarea copiilor de siguranță.

## 3. Structura fișierelor

Am organizat fișierele necesare migrărilor și
datelor demonstrative în următoarea structură:

    database/
    ├── migrations/
    │   └── 001_initial_schema.sql
    ├── seeds/
    │   └── demo_data.sql
    ├── migrate.php
    ├── seed.php
    └── schema.sql

    docs/
    ├── images/
    ├── database.md
    └── migrations.md

    var/
    └── backups/
        └── taskflow_before_seed.sql

Am separat fișierele SQL de scripturile PHP
pentru a facilita întreținerea proiectului.

## 4. Implementarea sistemului de migrări

Am creat fișierul:

    database/migrations/001_initial_schema.sql

În acest fișier am copiat structura bazei de date
elaborată în cadrul commitului anterior.

Am implementat scriptul:

    database/migrate.php

Prin intermediul acestui script am urmărit:

- Conectarea la server prin PDO.
- Crearea bazei de date, dacă aceasta nu există.
- Crearea tabelului migrations.
- Identificarea fișierelor de migrare.
- Executarea migrărilor neaplicate.
- Înregistrarea migrărilor executate.
- Evitarea executării repetate a migrărilor.
- Gestionarea erorilor.

Pentru executarea migrărilor am utilizat comanda:

    php database/migrate.php

Am verificat existența tabelului migrations
și înregistrarea migrării inițiale.

## 5. Structura bazei de date

După implementarea sistemului de migrări,
am obținut următoarele 16 tabele:

| Nr. | Tabel | Descriere |
|---:|---|---|
| 1 | users | Utilizatorii aplicației |
| 2 | roles | Rolurile utilizatorilor |
| 3 | user_roles | Asocierea utilizatorilor cu rolurile |
| 4 | teams | Echipele de lucru |
| 5 | team_members | Membrii echipelor |
| 6 | projects | Proiectele aplicației |
| 7 | project_members | Membrii proiectelor |
| 8 | task_statuses | Stările sarcinilor |
| 9 | tasks | Sarcinile proiectelor |
| 10 | task_dependencies | Dependențele dintre sarcini |
| 11 | time_entries | Înregistrările de pontaj |
| 12 | comments | Comentariile sarcinilor |
| 13 | attachments | Fișierele atașate |
| 14 | api_tokens | Tokenurile API |
| 15 | activity_logs | Jurnalul activităților |
| 16 | migrations | Evidența migrărilor |

## 6. Implementarea Seederului

Am creat fișierul:

    database/seeds/demo_data.sql

În acest fișier am definit datele demonstrative
necesare pentru testarea aplicației.

Am implementat scriptul:

    database/seed.php

Prin intermediul acestui script am realizat:

- Conectarea la baza de date prin PDO.
- Crearea utilizatorilor demonstrativi.
- Generarea și stocarea hashurilor parolelor.
- Citirea și executarea fișierului SQL.
- Utilizarea tranzacțiilor.
- Gestionarea excepțiilor.
- Anularea tranzacției în cazul unei erori.
- Afișarea statisticilor după populare.

Pentru executarea Seederului am utilizat:

    php database/seed.php

## 7. Datele demonstrative

Am populat baza de date cu următoarele
înregistrări demonstrative:

| Tabel | Înregistrări |
|---|---:|
| users | 2 |
| roles | 3 |
| user_roles | 2 |
| teams | 2 |
| team_members | 3 |
| projects | 3 |
| project_members | 4 |
| task_statuses | 4 |
| tasks | 6 |
| task_dependencies | 4 |
| time_entries | 4 |
| comments | 2 |
| attachments | 0 |
| api_tokens | 0 |
| activity_logs | 0 |
| migrations | 1 |
| Total | 36 |

Am păstrat tabelele attachments, api_tokens
și activity_logs fără date demonstrative,
deoarece acestea vor fi utilizate în etapele
ulterioare ale dezvoltării aplicației.

## 8. Utilizatorii și rolurile

Am introdus doi utilizatori demonstrativi:

| Utilizator | Email | Rol |
|---|---|---|
| Vicicu Viorel | viorel@example.test | admin |
| Iurasco Carmen | carmen@example.test | member |

Am definit trei roluri:

- admin
- manager
- member

Am utilizat funcția password_hash() pentru
stocarea securizată a parolelor.

Nu am stocat parolele în format text simplu.

## 9. Echipele și proiectele

Am creat două echipe demonstrative:

- Echipa TaskFlow.
- Echipa Design.

Am introdus trei proiecte:

| Proiect | Stare | Prioritate |
|---|---|---|
| TaskFlow Web | in_progress | high |
| Platforma educationala | completed | medium |
| Aplicatie mobila | planned | medium |

Am verificat relațiile dintre proiecte,
utilizatori, echipe și membrii proiectelor
prin interogări SQL de tip JOIN.

Am calculat progresul proiectelor în funcție
de numărul sarcinilor finalizate.

| Proiect | Sarcini | Finalizate | Progres |
|---|---:|---:|---:|
| TaskFlow Web | 4 | 2 | 50% |
| Platforma educationala | 1 | 1 | 100% |
| Aplicatie mobila | 1 | 0 | 0% |

## 10. Verificarea sistemului Kanban

Am definit patru stări pentru organizarea
sarcinilor în cadrul sistemului Kanban.

| Cod | Stare | Sarcini |
|---|---|---:|
| todo | De realizat | 2 |
| in_progress | În lucru | 1 |
| review | În verificare | 0 |
| done | Finalizat | 3 |

Am verificat distribuția sarcinilor și
asocierea acestora cu utilizatorii responsabili.

Din totalul de șase sarcini, trei sunt
finalizate, reprezentând 50%.

Am verificat integritatea relațiilor dintre
sarcini și stările Kanban.

În această etapă am verificat nivelul de date
necesar viitoarei interfețe Kanban.

## 11. Verificarea metodei CPM

Am utilizat metoda Critical Path Method
pentru determinarea duratei minime a proiectului.

Am analizat următoarele sarcini:

| Simbol | Sarcină | Durată |
|---|---|---:|
| A | Analiza cerințelor | 3 zile |
| B | Design interfață | 2 zile |
| C | Baza de date | 4 zile |
| D | Testarea aplicației | 1 zi |

Am stabilit următoarele dependențe:

- A -> B
- A -> C
- B -> D
- C -> D

Am identificat două drumuri:

| Drum | Calcul | Durată |
|---|---|---:|
| A -> B -> D | 3 + 2 + 1 | 6 zile |
| A -> C -> D | 3 + 4 + 1 | 8 zile |

Am determinat drumul critic:

    A -> C -> D

Durata minimă teoretică a proiectului este
de 8 zile, presupunând executarea în paralel
a sarcinilor independente și disponibilitatea
resurselor necesare.

Am utilizat interogări SQL recursive pentru
identificarea drumurilor complete.

### 11.1. Calcularea timpilor CPM

| Sarcină | ES | EF | LS | LF | Rezervă |
|---|---:|---:|---:|---:|---:|
| A | 0 | 3 | 0 | 3 | 0 |
| B | 3 | 5 | 5 | 7 | 2 |
| C | 3 | 7 | 3 | 7 | 0 |
| D | 7 | 8 | 7 | 8 | 0 |

Am determinat că sarcina B are o rezervă
de două zile, iar sarcinile A, C și D
formează drumul critic.

Am verificat și existența eventualelor
dependențe circulare sau invalide.

Implementarea algoritmului CPM în PHP
va fi realizată într-o etapă ulterioară.

## 12. Verificarea sistemului de pontaj

Am introdus patru înregistrări demonstrative
pentru evidența timpului de lucru.

| Utilizator | Minute | Ore |
|---|---:|---:|
| Vicicu Viorel | 420 | 7 |
| Iurasco Carmen | 180 | 3 |
| Total | 600 | 10 |

Am utilizat funcțiile SQL SUM(), COUNT()
și ROUND() pentru calcularea statisticilor.

Am calculat timpul lucrat pentru fiecare
utilizator, proiect și sarcină.

### 12.1. Compararea timpului estimat cu timpul lucrat

| Sarcină | Estimat | Lucrat | Diferență |
|---|---:|---:|---:|
| Analiza cerințelor | 8 h | 2 h | 6 h |
| Design interfață | 6 h | 3 h | 3 h |
| Baza de date | 12 h | 5 h | 7 h |
| Testarea aplicației | 4 h | 0 h | 4 h |
| Finalizare platformă | 10 h | 0 h | 10 h |
| Prototip mobil | 8 h | 0 h | 8 h |
| Total | 48 h | 10 h | 38 h |

Am obținut un total de 48 de ore estimate
și 10 ore înregistrate efectiv.

Diferența de 38 de ore reprezintă diferența
dintre estimări și pontajele înregistrate,
nu neapărat timpul rămas de lucru.

### 12.2. Pontajul zilnic

| Data | Minute | Ore |
|---|---:|---:|
| 20.11.2026 | 120 | 2 |
| 21.11.2026 | 180 | 3 |
| 22.11.2026 | 240 | 4 |
| 23.11.2026 | 60 | 1 |

Am verificat integritatea înregistrărilor
și asocierea acestora cu utilizatorii
și sarcinile existente.

## 13. Verificarea executării repetate

Am testat executarea repetată a Seederului
pentru a verifica prevenirea duplicării
datelor demonstrative.

Am executat de două ori comanda:

    php database/seed.php

Am comparat numărul înregistrărilor înainte
și după executarea repetată.

Rezultatele urmărite au fost:

| Indicator | Înainte | După |
|---|---:|---:|
| Utilizatori | 2 | 2 |
| Roluri | 3 | 3 |
| Echipe | 2 | 2 |
| Proiecte | 3 | 3 |
| Sarcini | 6 | 6 |
| Dependențe | 4 | 4 |
| Pontaje | 4 | 4 |
| Total ore lucrate | 10 | 10 |
| Total înregistrări | 36 | 36 |

Am verificat existența eventualelor duplicate
prin interogări SQL care utilizează GROUP BY
și HAVING COUNT(*) > 1.

Prin aceste teste am urmărit să confirm
că executarea repetată nu adaugă duplicate.

## 14. Copia de siguranță

Înainte de executarea repetată a Seederului
am realizat o copie de siguranță a bazei de date.

Am salvat copia în:

    var/backups/taskflow_before_seed.sql

Pentru protejarea datelor am adăugat
în fișierul .gitignore următoarea regulă:

    /var/backups/

Am verificat funcționarea regulii prin:

    git check-ignore var/backups/taskflow_before_seed.sql

Am confirmat că fișierul este ignorat de Git
și nu apare în lista fișierelor noi.

## 15. Măsuri de securitate

În cadrul acestei etape am utilizat
următoarele măsuri:

- Stocarea parolelor sub formă de hash.
- Utilizarea conexiunii PDO.
- Utilizarea tranzacțiilor pentru Seeder.
- Gestionarea excepțiilor.
- Verificarea migrărilor executate.
- Prevenirea duplicării datelor demonstrative.
- Verificarea integrității relațiilor.
- Verificarea dependențelor circulare.
- Excluderea copiilor de siguranță din Git.

Configurarea securizată a credențialelor
pentru mediul de producție și implementarea
controlului accesului vor fi dezvoltate
în etapele următoare.

## 16. Instalarea și executarea

Pentru inițializarea aplicației într-un mediu
local compatibil, utilizez următorii pași:

1. Pornesc serviciul MySQL din XAMPP.
2. Deschid terminalul în folderul proiectului.
3. Verific versiunea PHP.
4. Verific disponibilitatea extensiei PDO MySQL.
5. Execut migrările.
6. Execut Seederul.
7. Verific datele în phpMyAdmin.

Comenzile utilizate sunt:

    php -v
    php -m
    php database/migrate.php
    php database/seed.php

Pentru verificarea sintaxei utilizez:

    php -l database/migrate.php
    php -l database/seed.php

## 17. Dovezi și capturi de ecran

Am organizat dovezile activităților realizate
în directorul docs/images/.

### 17.1. Executarea migrărilor

![Executarea migrarilor](images/commit7_migrations.png)

### 17.2. Utilizatorii demonstrativi

![Utilizatorii demonstrativi](images/commit7_users.png)

### 17.3. Verificarea tabelelor

![Tabelele bazei de date](images/commit7_tables.png)

### 17.4. Statistica înregistrărilor

![Statistica inregistrarilor](images/commit7_statistics.png)

### 17.5. Verificarea proiectelor

![Proiectele demonstrative](images/commit7_projects.png)

### 17.6. Progresul proiectelor

![Progresul proiectelor](images/commit7_project_progress.png)

### 17.7. Sistemul Kanban

![Statistica Kanban](images/commit7_kanban_statistics.png)

### 17.8. Metoda CPM

![Calcularea drumului critic](images/commit7_cpm_paths.png)

### 17.9. Sistemul de pontaj

![Pontajul utilizatorilor](images/commit7_time_users.png)

### 17.10. Compararea timpului estimat cu timpul lucrat

![Compararea timpului](images/commit7_time_comparison.png)

### 17.11. Datele înainte de executarea repetată

![Seeder inainte](images/commit7_seed_before.png)

### 17.12. Executarea repetată a Seederului

![Executarea repetata](images/commit7_seed_repeat.png)

### 17.13. Datele după executarea repetată

![Seeder dupa](images/commit7_seed_after.png)

### 17.14. Protejarea copiei de siguranță

![Configurarea Gitignore](images/commit7_gitignore.png)

## 18. Rezultatele etapei

În cadrul acestei etape am realizat:

- Sistemul de migrări al bazei de date.
- Sistemul de populare cu date demonstrative.
- Organizarea celor 16 tabele.
- Crearea utilizatorilor și a rolurilor.
- Verificarea proiectelor și a sarcinilor.
- Verificarea datelor pentru sistemul Kanban.
- Calcularea drumului critic de 8 zile.
- Verificarea pontajului de 10 ore.
- Testarea executării repetate a Seederului.
- Protejarea copiilor de siguranță.
- Documentarea activităților realizate.

## 19. Concluzie

În urma realizării acestei etape am consolidat
cunoștințele privind bazele de date relaționale,
migrările SQL și automatizarea populării
bazelor de date prin intermediul PHP.

Am utilizat PDO pentru conectarea la baza
de date și am aplicat tranzacții pentru
gestionarea operațiilor Seederului.

Am verificat relațiile dintre utilizatori,
echipe, proiecte, sarcini și pontaje.

Prin aplicarea metodei CPM am determinat
drumul critic și durata minimă teoretică
a proiectului demonstrativ.

Consider că această etapă reprezintă
o bază importantă pentru implementarea
nivelului de acces la date, a entităților,
a Repository-urilor și a arhitecturii MVC
în cadrul aplicației TaskFlow.

---

Autor: Vicicu Viorel

Proiect: TaskFlow

Etapa: Commit 7 – Migrări și date demonstrative

Cahul, 2026