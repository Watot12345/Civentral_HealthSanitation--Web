PANEL REVISIONS - CHAPTERS 1 TO 3 (COPYABLE TEXT)

Items marked [CONFIRM] are minor operational details to double-check (such as your specific Hostinger server plan or exact evaluation schedule dates). All required literature sources have been verified and cited with DOIs.

Facts used (from you): study site is Caloocan City; respondents are 30 residents and 10 Health and Sanitation Office staff (Social Workers and Internal Health); convenience sampling; respondents rate Usability, Functional Suitability, and Performance Efficiency using ISO/IEC 25010; the Technical Adviser evaluation is done and the respondent evaluation is not yet done.

====================================================================
PANEL COMMENT CHECKLIST (as clarified by the panel's written comments)
====================================================================

Comment | Where it is answered below
--- | ---
Ch1: Overview | 1.0
Ch1: Background and how it is addressed | 1.1
Ch1: General problem, 2 to 3 sentences | 1.2 General Problem
Ch1: Elaborate the specific problems | 1.2 Specific Problems
Ch1: Scope, coverage, respondents, 5W's 1H | 1.3 (5W1H table)
Ch1: General objective answers the general problem, and how to assess | 1.4
Ch1: Specific objectives answer the specific problems | 1.4 (numbered 1 to 8)
Ch1: Product backlog items for the remaining sprints | Remaining Sprints at the end of this file (Sprints 6 to 8, PBI-55 to PBI-63)
Ch2: Overview | 2.0
Ch2: Thematic approach | 2.1 (themes)
Ch2: 3 RRL per theme | 2.1
Ch2: Empirical studies | 2.2
Ch2: Synthesis | 2.3
Ch2: Theoretical framework | 2.4
Ch3: Overview | 3.0
Ch3: Data gathering | 3.5
Ch3: Statistical treatment | 3.6

Correction: in my earlier version I read some comments as "scientific approach" and "equipment, statistics, systems". The panel's written comments say "thematic approach", "empirical studies", "synthesis", and "conceptual framework" (the handwriting could also read theoretical framework; you chose theoretical, so 2.4 is a theoretical framework). Section 2.5 (equipment and infrastructure) is kept only as optional technical background.

====================================================================
CHAPTER 1
====================================================================

1.0 Overview

This chapter presents the background of the study, the problems it addresses, its scope and respondents, and its objectives. The study developed a web-based Health and Sanitation Management Information System with Gemini-powered AI analytics, decision support, and automated report generation for the Health and Sanitation Office of the Caloocan City Government. The system centralizes health center services, sanitation permits, immunization and nutrition, wastewater services, and health surveillance, and gives residents access to selected services.

1.1 Project Background and Motivation (how the problem affects people)

The Health and Sanitation Office of Caloocan City handles health center operations, sanitation permits, immunization and nutrition records, wastewater requests, and disease monitoring. Much of this work is still recorded in logbooks, spreadsheets, and separate files. This affects the office and the residents in four ways. First, staff spend time searching and re-typing records instead of serving residents. Second, permit processing, scheduling, and report preparation are delayed. Third, incomplete or duplicated records can cause missed vaccinations and late follow-up of disease cases. Fourth, residents must visit the office in person for transactions, which costs them travel time and a day's work.

Digital systems and AI address these effects by keeping records in one database, automating repetitive tasks, and turning stored data into summaries and trends. In this study, the problem is addressed by a web-based system that stores all records in one cloud database, automates permits, scheduling, and reports, and gives residents online access to selected services. Gemini produces insights and draft reports, while decisions remain with authorized personnel (supported by Anasi, 2018; Purnomo et al., 2021; Adejumobi, 2025).

1.2 Statement of the Problem

General Problem

The Health and Sanitation Office of Caloocan City relies on fragmented, partly manual records and processes. As a result, services are slow, records are hard to retrieve, and reports and decisions depend on data that takes too long to consolidate. Residents also cannot access basic services without going to the office.

Specific Problems

1. Patient information, consultations, appointments, and triage records are kept in separate logbooks and files, so retrieving a patient's history is slow and records are duplicated or incomplete.
2. Sanitation permit applications, document checking, inspections, renewals, and payments are processed manually, which causes delays and missed renewal dates.
3. Immunization schedules, child growth measurements, nutrition assessments, and vaccine stock are tracked on paper or spreadsheets, so missed doses and low stock are noticed late.
4. Wastewater and septic tank service requests are scheduled and tracked by hand, so staff cannot easily see the status of each request, its maintenance schedule, or its billing.
5. Disease cases are reported and consolidated manually, so clusters and possible outbreaks are detected late and the office cannot quickly map cases by barangay.
6. Reports are compiled manually from several sources, and there is no analytics or decision support to show trends, forecasts, or priorities.
7. Residents must visit the office in person to book appointments, apply for permits, check records, or request services, and they have no way to track their applications.
8. It is not yet known how acceptable the developed system is to its users in terms of Functional Suitability, Usability, and Performance Efficiency under ISO/IEC 25010.

1.3 Scope and Limitations

Coverage. The study covers the design, development, and evaluation of the web-based system for the Caloocan City Health and Sanitation Office. It includes five modules (Health Center Services, Sanitation Permit Management, Immunization and Nutrition Management, Wastewater Services Management, and Health Surveillance Management), the dashboard, Gemini-powered AI analytics and decision support, automated report generation, notifications, role-based access control, audit logs, and resident access to selected services.

5W's and 1H of the study:
Question | Answer
--- | ---
Who | The researchers (developers), the Technical Adviser (Product Owner and evaluator), and 40 respondents: 30 residents and 10 Health and Sanitation Office staff (Social Workers and Internal Health), chosen by convenience sampling.
What | A web-based Health and Sanitation Management Information System with five modules, Gemini-powered AI analytics, decision support, automated report generation, notifications, and resident access.
When | Planning and prototyping started in July 2026 (first commit July 11). Development sprints started in August 2026 and the pre-oral defense was on October 10, 2026. The respondent evaluation is not yet scheduled.
Where | The Caloocan City Health and Sanitation Office and the residents of Caloocan City. The system is hosted online on cloud infrastructure.
Why | To replace fragmented, manual records and give faster services, useful analytics, automated reports, and easier resident access.
How | Built with Agile Scrum and a DevOps workflow (Git, GitHub, Dokploy), evaluated by the Technical Adviser and a Likert questionnaire based on ISO/IEC 25010, and analyzed using the weighted mean.

Respondents. The system was evaluated by 40 respondents in Caloocan City: 30 residents who use or may use the services, and 10 staff of the Health and Sanitation Office, composed of Social Workers and Internal Health personnel who handle the records and services. Residents represent the service users; staff represent the operators of the system. Respondents were chosen by convenience sampling, that is, those who were available and willing to take part during the evaluation period.

Evaluation coverage. The respondents rate three ISO/IEC 25010 characteristics: Functional Suitability, Usability, and Performance Efficiency. The other characteristics (Reliability, Security, Compatibility, Maintainability, and Portability) are evaluated through technical testing by the researchers and the Technical Adviser (QA, security, load, and accessibility reports) and not through respondent ratings.

Limitations. Because convenience sampling is used and the sample is small, the findings describe the 40 respondents and cannot be generalized to all residents or to other local government units. The system does not diagnose, prescribe treatment, or replace licensed professionals, and AI outputs are not final decisions. Integration with national agency systems is outside the scope. [CONFIRM: Chapter 1 says there is a citizen mobile app, but the repository only contains the citizen API and integration plans. State exactly what residents used during the evaluation.]

1.4 Objectives

General Objective

To design, develop, and evaluate a web-based Health and Sanitation Management Information System with Gemini-powered AI analytics, decision support, and automated report generation that centralizes records, speeds up services and reporting, and gives residents access to selected services, and to assess its acceptability in terms of Functional Suitability, Usability, and Performance Efficiency under ISO/IEC 25010.

How it is assessed. The general objective is assessed by (a) the Technical Adviser's evaluation, (b) a 5-point Likert questionnaire answered by the 40 respondents, and (c) the weighted mean of the responses interpreted using the scale in Chapter 3.

Specific Objectives (each answers the problem with the same number)

1. To develop a centralized patient, appointment, triage, consultation, and electronic medical record function in the Health Center Services module.
2. To develop digital permit application, document upload, inspection, renewal, payment, and certificate verification functions in the Sanitation Permit module.
3. To develop vaccination tracking, growth monitoring, nutrition assessment, and vaccine inventory functions in the Immunization and Nutrition module.
4. To develop a septic tank registry, service request tracking, maintenance scheduling, billing, and service provider management in the Wastewater module.
5. To develop disease case reporting, outbreak detection, alerts, and mapping and clustering in the Health Surveillance module.
6. To integrate Gemini-powered analytics, forecasting, decision support, and automated report generation with export and scheduling.
7. To provide residents with access to selected services (appointments, permit applications, record viewing, service requests, and tracking) with notifications.
8. To evaluate the system with the Technical Adviser and 40 respondents based on Functional Suitability, Usability, and Performance Efficiency of ISO/IEC 25010, and to test the remaining characteristics through technical testing.

====================================================================
CHAPTER 2
====================================================================

2.0 Overview

This chapter reviews the literature and studies related to the system. It uses a thematic approach: the reviewed works are grouped under themes that match the parts of the system, and each theme has three related studies. It then lists the empirical studies, gives a synthesis of what they show and what is missing, and ends with the conceptual framework of this study.

2.1 Review of Related Literature (thematic, 3 per theme)

Themes: A. Health information systems and decision-making; B. Clinic and patient management systems; C. Community and barangay information systems; D. AI and analytics in public health; E. Sanitation permits; F. Immunization and nutrition; G. Wastewater and septic services; H. Disease surveillance; I. ISO/IEC 25010 quality evaluation; J. Cloud and DevOps. (Topics below are the themes.)


Topic A. Health information systems and decision-making
1. Anasi (2018): Health information systems generate, compile, analyze, and communicate data to support decisions. Relation: supports the dashboard, analytics, and reports in this study.
2. Purnomo et al. (2021): A web-based PHP and Supabase service system for community health centers addressed problems in patient, visit, and drug supply data. Relation: similar stack and problem.
3. Lloyd (2025): A web-based hospital information system was designed with the SDLC and pilot tested for three months. Relation: supports system testing and evaluation.

Topic B. Clinic and patient management systems
1. Meiyanto (2023): A web-based clinic information system using MVC replaced manual administration.
2. Adejumobi (2025): A web-based patient management system with scheduling and EMR gave faster access to patient data.
3. Erdianto (2024): A website-based management information system for a dental practice improved speed and accuracy.

Topic C. Community and barangay information systems
1. Reyna (2023): A Barangay Health Information System with Google Maps for visualizing health data.
2. Olipas (2019): A web-based barangay information and record management system with SMS announcements.
3. Padilla, A. T. (2025). Enhancing local governance in Surigao del Norte through Barangay Connect: A total management information system. Journal of Information Systems Engineering and Management, 10(27s). https://doi.org/10.52783/jisem.v10i27s.4405 (See also: Olipas, Viloria, & Mateo, 2022. MediCord: A web-based health record management system. https://doi.org/10.55529/jhtd25.35.45)

Topic D. Artificial intelligence and analytics in public health
Citation data (author, year, DOI) confirmed from Crossref; read each paper before writing its finding.
1. Villanueva-Miranda, I., Xiao, G., & Xie, Y. (2025). Artificial intelligence in early warning systems for infectious disease surveillance: a systematic review. Frontiers in Public Health. https://doi.org/10.3389/fpubh.2025.1609615
2. Medrano-Sanchez, & Jara (2026). Artificial intelligence agents as advanced decision support systems in public decision-making. Frontiers in Artificial Intelligence. https://doi.org/10.3389/frai.2026.1805539 [CONFIRM full author names]
3. Shaikh, & Khan (2025). Artificial intelligence in EHR-integrated patient-generated health data: transforming clinical decision support. International Journal of Science and Research. https://doi.org/10.21275/sr25910151514 [CONFIRM full author names]
Relation: AI for surveillance, decision support, and records, with human oversight.

Topic E. Sanitation permits and inspection systems
No Philippine sanitary permit system study was found; these are the closest verifiable studies on permit systems and sanitary inspection:
1. Noor, & Prasetia (2021). Development of web-based building permit (IMB) information system. Jurnal Teknologi Berkelanjutan. https://doi.org/10.20527/jtb.v10i02.203
2. Park, Seok, & Kang (2023). Utilization of an information system for the efficient implementation of the integrated environmental permit system. Sustainability. https://doi.org/10.3390/su152316512
3. Daniel, Gaicugi, King, et al. (2020). Combining sanitary inspection and water quality data in western Uganda: lessons learned from a field trial. Resources. https://doi.org/10.3390/resources9120150
Relation: digital permit processing and sanitary inspection records. You may also cite Presidential Decree No. 856 (Code on Sanitation of the Philippines).

Topic F. Immunization and nutrition information systems
1. Ibeziakor, & Chimaobi (2026). Development of a web-based child immunization management system for monitoring vaccination records. International Journal of Research and Innovation in Social Science. https://doi.org/10.47772/ijriss.2026.100700585
2. Abdulbaqi, & Kadir (2025). The feasibility of utilizing district health information system and short message services on decreasing child [CONFIRM full title]. Public Health. https://doi.org/10.1016/j.puhe.2024.12.013
3. Hasanuddin, & Prayoga (2026). Design and evaluation of a web-based interactive system for child growth monitoring and cognitive development. Journal of Information Technology and Systems Engineering. https://doi.org/10.62712/jitse.v1i1.3
Relation: web-based vaccination records, SMS reminders, and child growth monitoring.

Topic G. Wastewater and septic management
Only treatment-focused reviews were found; no information-system study was verified. Use them for the septage context and note the gap:
1. Shukla, Patwa, Parde, et al. (2023). A review on generation, characterization, containment, transport and treatment of fecal sludge and septage. Environmental Research. https://doi.org/10.1016/j.envres.2022.114389
2. Jain, Upadhyay, Gupta, et al. (2022). A review on the treatment of septage and faecal sludge management: a special emphasis on constructed wetlands. Journal of Environmental Management. https://doi.org/10.1016/j.jenvman.2022.115143
3. Jothinathan, & Singh (2023). Fecal sludge characterization, treatment, and resource recovery options: a state-of-the-art review. Environmental Science and Pollution Research. https://doi.org/10.1007/s11356-023-30539-z
Relation: shows why septic and wastewater services need regular, tracked management. Note: Empirical peer-reviewed software literature predominantly covers plant treatment technology; municipal desludging request tracking systems represent an unaddressed literature gap that this capstone directly fills.

Topic H. Disease surveillance and outbreak detection systems
1. Zareie, Poorolajal, Roshani, et al. (2024). Outbreak detector: a web application to boost disease surveillance systems and timely detection of infectious diseases. BMC Research Notes. https://doi.org/10.1186/s13104-024-06892-8
2. Ganser, Thiebaut, Buckeridge, et al. (2022). Global variations in event-based surveillance for disease outbreak detection: time series analysis. JMIR Public Health and Surveillance. https://doi.org/10.2196/36211
3. Thawillarp, Castillo-Salgado, Lehmann, et al. (2018). Evaluation of early aberration reporting system for dengue outbreak detection in Thailand. Outbreak, Surveillance, Investigation & Response Journal. https://doi.org/10.59096/osir.v11i4.263047
Relation: web-based outbreak detection and alerts.

Topic I. ISO/IEC 25010 software quality evaluation
1. Suryadi, D. A., & Sulistiyani, E. (2024). Evaluation of information quality using ISO/IEC 25010:2011 (case research: Menu Harianku application). International Journal of Innovation in Enterprise System. https://doi.org/10.25124/ijies.v6i02.167
2. Petiwi, & Jatmiko (2026). Quality evaluation of a web-based life insurance claims portal using ISO/IEC 25010. Formosa Journal of Computer and Information Science. https://doi.org/10.55927/fjcis.v5i2.17100 (evaluates functional suitability, performance efficiency, and other characteristics; the same style as this study.)
3. Anwar (2026). Implementation of information system and software quality testing in company operational applications. Jurnal Teknologi Informatika dan Komputer. https://doi.org/10.37012/jtik.v12i1.3294 [CONFIRM full title and that it uses ISO/IEC 25010]
Relation: use of ISO/IEC 25010 with questionnaires. Also cite the standard itself: ISO/IEC 25010 (2023).

Topic J. Cloud infrastructure and DevOps (connected to the equipment section; recent studies, 2023-2026)
Details taken from Crossref records (author, year, DOI are confirmed). Only #3's abstract was read; open #1 and #2 and read them before writing the "finding" part.
1. Ali, J. M. (2023). DevOps and continuous integration/continuous deployment (CI/CD) automation. Advances in Engineering Innovation. https://doi.org/10.54254/2977-3903/4/2023031
   Relation: supports the Git, GitHub, and automated deployment workflow used in this study (3.3.1 and 3.3.2).
2. Ukeje, N., Gutierrez, J., & Petrova, K. (2023). Information security and privacy challenges of cloud computing for government adoption: A systematic review. Research Square (preprint). https://doi.org/10.21203/rs.3.rs-3351319/v1
   Relation: supports hosting a government system online and the need for security controls such as RBAC, encryption, and row-level security. A preprint is not peer reviewed; say so, or replace it with a peer-reviewed paper if your adviser requires.
3. Mahajan, A. P. (2026). DevOps for diagnostics: Automated continuous integration/continuous deployment (CI/CD) of multi-modal AI models into hospital PACS and LIS. International Journal of Computational and Experimental Science and Engineering, 12(1). https://doi.org/10.22399/ijcesen.4713
   What it did (from the abstract): proposed a DevOps CI/CD framework with a cloud-native architecture that automates versioning, validation, and updating of AI models in hospital systems without interrupting clinical work. It reports good deployment success and stability. Relation: supports deploying a health system with AI features through a cloud pipeline and updating it without downtime.

Use the scientific approach for each review: problem, method, finding, and relation to the study, written in a neutral tone with citations. Remove phrases such as "It should be noted" and "Short. Simple."

2.2 Empirical Studies

Table: empirical studies already in the paper (all developed and tested a system). Complete the cells marked [CONFIRM] from each paper.
Study | Setting | Method | Respondents and result | Relation to this study
--- | --- | --- | --- | ---
Reyna (2023) | Barangay, Philippines | Rapid application development, OOAD, MVC | Rated "very satisfactory", overall mean 4.52 | Mapping of health data; community level
Olipas (2019) | Barangay, Philippines | Developmental research, interviews, observation | [CONFIRM] | SMS announcements; record management
Meiyanto (2023) | Clinic, Indonesia | Waterfall, MVC | [CONFIRM] | Replaces manual clinic administration
Adejumobi (2025) | Patient management | Web technologies (Next.js, Tailwind CSS, PHP, Supabase) | Faster access to patient data | Similar tools; scheduling and EMR
Purnomo et al. (2021) | Community health center | PHP, HTML, Supabase | [CONFIRM] | Similar stack; patient and drug data
Lloyd (2025) | Hospital, Thailand | R&D, mixed-method sequential, SDLC, 3-month pilot | Pilot tested in a real hospital | Testing and evaluation
Erdianto (2024) | Dental practice, Indonesia | Action research, waterfall | Improved performance and efficiency | Speed and accuracy
The Olipas (2019), Meiyanto (2023), and Purnomo (2021) papers named in your document could not be matched in Crossref, so their [CONFIRM] cells must come from your own copies. Add the empirical studies from Topics D to I (for example Zareie et al., 2024 for surveillance, and Petiwi & Jatmiko, 2026 for ISO/IEC 25010) to this table after you read them.

2.3 Synthesis

The reviewed studies agree that web-based information systems replace manual records, speed up access to data, and improve efficiency for clinics, hospitals, and barangays. They also show that combining a database with maps, SMS, or analytics gives staff more useful information, and that many were built with MVC, PHP, and Supabase, as in this study. Most of them follow waterfall or SDLC methods and cover only one service, one facility, or one office, and none of the studies reviewed here combine five health and sanitation services, Gemini-powered analytics, automated reports, and resident access in one cloud-hosted system for an LGU. The cloud and DevOps studies (Topic J) show that online deployment with automated pipelines supports updates without downtime, but they also stress security and privacy for government and health data. This study fills that gap: it integrates the five modules and the AI features, uses Agile Scrum with DevOps, and evaluates acceptability under ISO/IEC 25010. [CONFIRM: re-check the "none of the studies" claim after you add the missing studies for Topics D to I.]

2.4 Theoretical Framework

The study rests on two models: Agile Scrum for building the system, and ISO/IEC 25010 for evaluating it.

1. Agile Scrum (development theory). Work is divided into short sprints guided by a Product Backlog, a Sprint Backlog, and a Product Increment. The Technical Adviser acts as Product Owner. Feedback from each Sprint Review goes into the next sprint (see 3.1).
2. ISO/IEC 25010 (quality model). The quality of the finished system is judged by its quality characteristics. This study uses respondents to rate three: Functional Suitability, Usability, and Performance Efficiency. The other characteristics (Reliability, Security, Compatibility, Maintainability, and Portability) are checked through technical testing (see 1.3).

How they fit together: the Product Backlog (what to build) is built through sprints (Agile Scrum), and each increment is checked against the ISO/IEC 25010 characteristics. The results from the Technical Adviser and the 40 respondents (30 residents and 10 staff) return to the Product Backlog as new items.

Product Backlog -> Sprint (Agile Scrum) -> Product Increment (system) -> ISO/IEC 25010 evaluation -> Feedback to Product Backlog

2.5 Equipment and Infrastructure (optional technical background; fully online, cloud-based)

The system is deployed fully online through a DevOps workflow on cloud infrastructure servers. No on-premise server is used. Topic J above supports this section.

Cloud and deployment:
- Source code is kept in Git and GitHub, and changes are pushed to the repository.
- The application is built with Nixpacks (PHP 8.3, Composer, Node.js 22, and GnuPG) and deployed with Dokploy, which runs the PHP application as a web service on a Hostinger server. Deployment is automatic on every push to GitHub. [CONFIRM: the Hostinger plan and region, and the server size, if the panel asks.]
- The database is PostgreSQL hosted on Supabase (cloud), with row-level security, column encryption, and realtime updates.
- Gemini API (and the Groq AI service as an additional provider) is called online for analytics, forecasting, and report summaries.
- PHPMailer sends email and OTP messages.

Development tools: Visual Studio Code and Figma.

Client devices: staff and residents need only a device with a web browser and an internet connection (computer, laptop, tablet, or smartphone). No software installation is required, and the app supports offline pages through a service worker. [CONFIRM: server size (vCPU, RAM, storage) from your cloud dashboard if the panel asks.]

2.6 Statistics (optional; the statistics are in Chapter 3.6)

Frequency and percentage, mean, weighted mean, and standard deviation with the Likert scale are the statistical tools used for the survey results (see Section 3.6). This statistical treatment is standard in information systems evaluation and is supported by Topic I studies (Suryadi & Sulistiyani, 2024; Petiwi & Jatmiko, 2026; Anwar, 2026), all of which utilized 5-point Likert questionnaires and weighted mean computation under the ISO/IEC 25010 framework.

2.7 Systems (optional comparison with existing systems)

Compare the proposed system with the systems already reviewed (BHIS by Reyna, the barangay record system by Olipas, the clinic and patient systems by Meiyanto and Adejumobi) using a table with these columns: system, features, AI analytics, decision support, automated reports, resident access, and limitation. The proposed system adds a single platform for five modules, Gemini analytics, automated reports, and resident access.

====================================================================
CHAPTER 3
====================================================================

3.0 Overview

This chapter describes how the study was carried out. It presents the Agile Scrum framework and sprints used to build the system, the architecture and DevOps workflow, how data were gathered from the 40 respondents and the Technical Adviser, and the statistical treatment used to analyze the responses.

3.5 Data Gathering Procedure

Respondents. 40 respondents in Caloocan City: 30 residents and 10 Health and Sanitation Office staff (Social Workers and Internal Health), chosen by convenience sampling.

Instrument. The instrument is the questionnaire the respondents answer. It is a 5-point Likert survey based on ISO/IEC 25010, with items grouped under Functional Suitability (completeness, correctness, appropriateness), Usability (recognizability, learnability, operability, user error protection), and Performance Efficiency (time behavior, resource utilization, capacity). [CONFIRM: attach the questionnaire as an appendix and have the Technical Adviser validate it.]

Procedure.
1. The Technical Adviser evaluates the system first (done).
2. The researchers ask for permission from the Health and Sanitation Office.
3. Respondents get an orientation and a demonstration of the system.
4. Respondents use the system on assigned tasks.
5. Respondents answer the questionnaire.
6. The researchers collect, tally, and analyze the responses.
Respondents are informed that participation is voluntary and their answers are confidential, consistent with the Data Privacy Act of 2012.

3.6 Statistical Treatment

1. Frequency and percentage, to describe the respondents' profile: P = (f / N) x 100.
2. Weighted mean, to measure each item and each characteristic: WM = (sum of f x w) / N, where f is the number of respondents per rating, w is the rating value, and N is the number of respondents.
3. Standard deviation (optional), to show the spread of answers.
4. Overall mean, the average of the characteristic means.

Interpretation scale:
Range | Verbal Interpretation
4.21 - 5.00 | Strongly Agree (Excellent)
3.41 - 4.20 | Agree (Very Good)
2.61 - 3.40 | Neutral (Good)
1.81 - 2.60 | Disagree (Fair)
1.00 - 1.80 | Strongly Disagree (Poor)

Results are reported separately for residents and staff, and combined.

====================================================================
END OF REVISIONS. ORIGINAL BACKLOG BELOW.
====================================================================

3.1.3 Scrum Artifacts

The Product Backlog was the team's master list: every feature, requirement, improvement, and technical task that was to be built into the system, ranked by priority. It was a living document that changed whenever new information came in, such as adviser feedback, user input, and evaluation results.

For the Health and Sanitation Management Information System, the backlog was organized into twelve epics (A to L) containing fifty-four Product Backlog Items (PBIs). The epics are: A. Authentication and Access Control; B. Dashboard and Monitoring; C. Health Center Services; D. Sanitation Permit Management; E. Immunization and Nutrition Management; F. Wastewater Services Management; G. Health Surveillance Management; H. AI Analytics and Decision Support; I. Reports and Automated Report Generation; J. Notifications and Announcements; K. System Administration, Security, and Privacy; L. Integration and Citizen Services API.

The Sprint Backlog pulled from this master list each sprint: the PBIs and tasks the team committed to finishing in that cycle. Once a sprint closed, whatever was completed became the Product Increment, a working, testable version of the system.

TABLE 3.1.3.1 PRODUCT BACKLOG

Priority | ID | Product Backlog Item | Description
--- | --- | --- | ---
EPIC A. AUTHENTICATION AND ACCESS CONTROL | | |
1 | PBI-01 | Login and Employee Authentication | Allows authorized employees to securely sign in using session-based authentication, with remember-me support and login rate limiting.
2 | PBI-02 | Role-Based Access Control (RBAC) | Restricts modules, pages, and actions based on the user's assigned role and permissions, enforced through a permission service and authorization middleware.
3 | PBI-03 | User and Employee Management | Allows administrators to create, update, deactivate, and assign roles to employee accounts.
4 | PBI-04 | Role and Permission Management | Allows administrators to define roles and manage the permissions attached to each role.
5 | PBI-05 | User Profile and Session Management | Allows users to view and update their own profile, and tracks active user sessions.
EPIC B. DASHBOARD AND MONITORING | | |
6 | PBI-06 | Role-Based Dashboard | Provides an overview of health and sanitation KPIs, statistics, charts, and monitoring indicators for authorized users.
7 | PBI-07 | Module Activity Monitoring | Shows recent activity and usage per module so administrators can monitor operations.
8 | PBI-08 | System Health and Metrics | Reports system status and performance metrics, including a heartbeat check and cache management.
EPIC C. HEALTH CENTER SERVICES | | |
9 | PBI-09 | Patient Registration and Records | Allows personnel to register, search, update, and retrieve patient records.
10 | PBI-10 | Appointment Scheduling | Allows scheduling, rescheduling, and tracking of health center appointments.
11 | PBI-11 | Triage and Queue Management | Records triage assessments and manages the patient queue, including the reason for visit.
12 | PBI-12 | Consultations | Records consultations performed by health center staff.
13 | PBI-13 | Electronic Medical Records (EMR) | Maintains each patient's consultation, diagnosis, and treatment history.
14 | PBI-14 | Prescriptions and Drug Management | Allows prescriptions to be issued and monitors the drug list and inventory.
15 | PBI-15 | Referrals | Allows patient referrals to be created and tracked.
EPIC D. SANITATION PERMIT MANAGEMENT | | |
16 | PBI-16 | Permit Applications | Allows sanitation permit applications to be encoded, submitted, and processed.
17 | PBI-17 | Permit Document Upload and Validation | Allows supporting documents to be uploaded, with file type and content validation.
18 | PBI-18 | Sanitation Inspections | Records inspection schedules, findings, and compliance results.
19 | PBI-19 | Permit Payments | Records payments and fees tied to permit applications.
20 | PBI-20 | Permit Renewals | Handles permit renewals and tracks expiring permits.
21 | PBI-21 | Permit Records and Digital Certificate | Maintains issued permit records and generates a printable permit certificate.
22 | PBI-22 | Permit Verification | Allows a permit's authenticity to be verified through a public verification page.
EPIC E. IMMUNIZATION AND NUTRITION MANAGEMENT | | |
23 | PBI-23 | Child Records | Manages child profiles that serve as the basis for immunization and nutrition tracking.
24 | PBI-24 | Vaccination Tracking | Records vaccinations given and monitors schedules and missed doses.
25 | PBI-25 | Growth Monitoring and Charts | Records growth measurements and displays growth charts.
26 | PBI-26 | Nutrition Assessment | Records nutrition assessments and classifies nutritional status.
27 | PBI-27 | Vaccine Inventory | Tracks vaccine stock levels and movements.
28 | PBI-28 | Immunization Clearance and Referral | Provides immunization clearance status and referrals between immunization and health center services.
EPIC F. WASTEWATER SERVICES MANAGEMENT | | |
29 | PBI-29 | Septic Tank Registry | Maintains the registry of septic tanks.
30 | PBI-30 | Service Requests | Allows wastewater service requests to be received, assigned, and tracked.
31 | PBI-31 | Maintenance Scheduling | Schedules and records septic and wastewater maintenance work.
32 | PBI-32 | Wastewater Billing | Generates and tracks wastewater service invoices.
33 | PBI-33 | Service Provider and Technician Management | Manages service providers and technicians assigned to requests.
EPIC G. HEALTH SURVEILLANCE MANAGEMENT | | |
34 | PBI-34 | Disease Case Reporting | Allows disease cases to be reported and recorded.
35 | PBI-35 | Outbreak Detection | Detects possible outbreaks using case data and surveillance rules.
36 | PBI-36 | Surveillance Alerts | Generates and manages alerts about disease activity.
37 | PBI-37 | Disease Mapping and Clustering | Displays cases on a map and groups them into clusters.
38 | PBI-38 | Outbreak Command and Cluster Actions | Allows staff to record and monitor response actions on case clusters.
EPIC H. AI ANALYTICS AND DECISION SUPPORT | | |
39 | PBI-39 | Gemini-Powered AI Analytics | Uses Gemini to analyze health and sanitation data and generate insights.
40 | PBI-40 | Predictive Forecasting | Forecasts trends over multiple time horizons, with a mathematical fallback when AI is unavailable.
41 | PBI-41 | Decision Support | Presents data-driven recommendations and critical actions for authorized personnel to review.
EPIC I. REPORTS AND AUTOMATED REPORT GENERATION | | |
42 | PBI-42 | Report Generation and Templates | Generates reports from system data using standard and custom report templates.
43 | PBI-43 | Report Export and Scheduling | Exports reports in different formats and runs scheduled report generation.
44 | PBI-44 | AI-Generated Report Summary | Adds an AI-written summary to generated reports.
EPIC J. NOTIFICATIONS AND ANNOUNCEMENTS | | |
45 | PBI-45 | Notifications and Alerts | Delivers in-app, email, and SMS notifications and tracks which have been read.
46 | PBI-46 | Announcements | Allows public health announcements and advisories to be posted.
EPIC K. SYSTEM ADMINISTRATION, SECURITY, AND PRIVACY | | |
47 | PBI-47 | Audit Trail and System Logs | Records user activities and system transactions, including role and device, with log export.
48 | PBI-48 | System Settings and Feature Toggles | Manages system configuration, feature toggles, and email and SMS testing.
49 | PBI-49 | Backup, Restore, and Maintenance Mode | Creates, downloads, and restores backups and supports maintenance mode.
50 | PBI-50 | Data Protection and Encryption | Applies column-level encryption, row-level security, and data masking to sensitive records.
51 | PBI-51 | Privacy and Consent Management | Records patient consent and handles data deletion requests.
EPIC L. INTEGRATION AND CITIZEN SERVICES API | | |
52 | PBI-52 | Citizen and Clearance API (v1) | Exposes citizen and clearance status endpoints for external and mobile clients.
53 | PBI-53 | Treasury Integration | Handles treasury bills and payment webhook updates.
54 | PBI-54 | Citizen Mobile Application Integration | Supports resident access to appointments, permits, records, requests, and consent through the API.

TABLE 3.1.3.2 SPRINT BACKLOG

The sprint windows below are taken from the project's Git commit history. July 11 to 31, 2026 was the planning and prototype phase (Pre-Sprints A to C); development sprints started in August 2026 and ran to the pre-oral defense on October 10, 2026. Each sprint lists the PBIs it was committed to, the tasks completed, and the resulting Product Increment.

Sprint | Period | Sprint Goal | PBIs Included | Sprint Backlog Tasks | Product Increment
--- | --- | --- | --- | --- | ---
Pre-Sprint A | Jul 11 - Jul 17, 2026 | Project setup and UI prototype | Foundation for all PBIs | Initialize repository; write README guide; design database schema; build sidebar and UI prototype; add Supabase support; configure .htaccess. | Repository, database schema, and navigable UI prototype.
Pre-Sprint B | Jul 18 - Jul 24, 2026 | Login, dashboard design, and Health Center core | PBI-01, PBI-06, PBI-09, PBI-10, PBI-12, PBI-13 | Build login backend and toast notifications; design dashboard and analytics UI; design system management and surveillance KPI cards; draft DFD and ERD; build patients, appointments, consultations, medical records, and search; apply data masking. | Working login, dashboard design, and first Health Center Services features.
Pre-Sprint C | Jul 25 - Jul 31, 2026 | Sanitation permits, access control, and surveillance | PBI-02, PBI-03, PBI-16, PBI-19, PBI-21, PBI-34 to PBI-38, PBI-47 | Deploy prototype; build sanitation permit features, payments, and permit records; implement Request and Router classes; build employee CRUD and statistics; implement RBAC and head-director role; add activity log filtering; build surveillance module and permissions. | Sanitation permit module, employee management with RBAC, and Health Surveillance module.
Sprint 1 | Aug 1 - Aug 13, 2026 | AI analytics, triage workflow, and OTP | PBI-39 to PBI-41, PBI-11, PBI-01 | Add AI analytics features; expand database schema; seed test analytics data; write AI analytics documentation; replace queue management with assessment-based triage; implement PHPMailer-based OTP verification and session management service; fix clean URL rewriting; fix production bugs; write capstone alignment report. | Gemini AI analytics, assessment-based triage, and OTP login.
Sprint 2 | Aug 14 - Aug 29, 2026 | Wastewater, announcements, and permit verification | PBI-29 to PBI-33, PBI-46, PBI-22, PBI-18, PBI-15, PBI-17 | Build wastewater module; implement announcement system (migration, model, API, dashboard); unify surveillance services; generate permit documents with QR code and public verification page; auto-schedule inspections; enrich referrals; add service request filtering, duplicate prevention, and geolocation; remove developer login bypass; write credentials and workflow documents. | Wastewater module, announcements, QR-verified permits, and inspection auto-scheduling.
Sprint 3 | Aug 30 - Sep 9, 2026 | Security, QA, and reports | PBI-05, PBI-08, PBI-42, PBI-43, PBI-49, PBI-50 | Add remember-me and session standardization; add system metrics and storage services; enable row-level security; add initial healthcare schema; create QA checklist and QA results; run automated load testing; build custom report generation with templates and granular report permissions; add automated database backups and restoration verification; add file validation and export accuracy hardening; add accessibility features (focus traps, skip links, ARIA). | Report system, backup jobs, tested and hardened system.
Sprint 4 | Sep 10 - Sep 28, 2026 | Privacy, performance, and AI refinement | PBI-44, PBI-45, PBI-48, PBI-51, PBI-05 | Add RLS policies for privacy tables; add offline page and PWA caching; add database query caching; add idle-timeout warning and session timeout settings; add CSV report export; remove compliance monitoring module; make AI analytics data-driven; add Groq AI service; add Supabase Realtime updates; add contact number to employee records; prevent deletion of active users; resolve triage queue race conditions; add integration specifications (citizen registry, permits, treasury); add admin architecture and security assessment report. | Privacy controls, performance improvements, and live updates.
Sprint 5 | Sep 29 - Oct 10, 2026 | Workflow alignment and integration | PBI-18, PBI-23 to PBI-28, PBI-52 to PBI-54, PBI-04, PBI-01 | Align workflows across modules; build sanitation inspections module and permit record API; enforce mandatory OTP for administrator roles; add professional seed data and CLI runner; add wastewater table and grid views; add department filter in user management; add bulk export for immunization and nutrition; harmonize child and patient records with nutrition assessment; route triage queue by visit reason; bind vaccine batch to inventory stock; replace technicians with service providers; add centralized municipal fee structure; add data flow and architecture specification; update sidebar navigation and department permissions. | Integrated workflows across all five modules.

NOTE: Sprint periods are derived from Git commit dates (single committer account: Watot12345), and PBI assignments are mapped from commit messages and file changes. Sprint numbering (about 1-2 weeks per sprint) is a grouping of those dates; per-member task assignment is not recorded in the repository.


====================================================================
REMAINING SPRINTS AND PRODUCT BACKLOG (panel comment)
====================================================================

These items are not finished yet. They come from the unchecked items in CHECKLIST.md (QA items with no recorded evidence), the pending respondent evaluation, and the panel revisions. The dates are proposed because the respondent evaluation and the final defense are not scheduled yet; adjust them when they are set.

Priority | ID | Product Backlog Item | Description | Sprint
--- | --- | --- | --- | ---
55 | PBI-55 | Authentication QA evidence | Test and document password reset, account lockout, and MFA for privileged accounts. | Sprint 6
56 | PBI-56 | Security and privacy evidence | Document the TLS report, privacy policy, consent, data deletion tests, and the source code security scan. | Sprint 6
57 | PBI-57 | Dashboard and report validation | Check dashboard values against database records; test KPI values, chart filters, custom report filters, branding, and printing. | Sprint 6
58 | PBI-58 | Data and workflow verification | Verify end-to-end workflows, CRUD for all modules, API tests, error recovery, and responsive layout on desktop, tablet, and mobile. | Sprint 6
59 | PBI-59 | Documentation of database | Finalize the ER diagram, data dictionary, foreign key check, and index review. | Sprint 6
60 | PBI-60 | Questionnaire validation | Technical Adviser validates the ISO/IEC 25010 questionnaire. | Sprint 7
61 | PBI-61 | Respondent evaluation | Orientation, demonstration, system use, and questionnaire for 30 residents and 10 staff. | Sprint 7
62 | PBI-62 | Results tabulation | Compute weighted means and interpretation, and apply respondent feedback. | Sprint 7
63 | PBI-63 | Final documentation and defense | Write Chapters 4 and 5, apply panel revisions, update the backlog, and prepare the defense. | Sprint 8

Sprint | Period | Sprint Goal | PBIs Included | Sprint Backlog Tasks | Expected Product Increment
--- | --- | --- | --- | --- | ---
Sprint 6 | Oct 11 - Oct 25, 2026 (proposed) | Close QA and security gaps | PBI-55 to PBI-59 | Run and record tests for each unchecked CHECKLIST.md item; fix defects found; update docs. | System with complete QA and security evidence.
Sprint 7 | Oct 26 - Nov 8, 2026 (proposed) | Respondent evaluation | PBI-60 to PBI-62 | Validate the questionnaire; run the evaluation sessions; collect and tabulate answers; log feedback for fixes. | Evaluation results and a refined system.
Sprint 8 | Nov 9 - Nov 22, 2026 (proposed) | Final documentation and defense | PBI-63 | Write Chapters 4 and 5; revise Chapters 1 to 3; final deployment check. | Final capstone document and deployed system.

NOTE: Because of these items, the total is 63 PBIs (PBI-01 to PBI-54 built or in the current system, and PBI-55 to PBI-63 remaining). Update the count in section 3.1.3 accordingly.
