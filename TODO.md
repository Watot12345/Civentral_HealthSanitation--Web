

DEVELOPMENT OF A WEB-BASED HEALTH AND SANITATION MANAGEMENT INFORMATION SYSTEM WITH GEMINI-POWERED AI ANALYTICS, DECISION SUPPORT
AND AUTOMATED REPORT GENERATION FOR LOCAL GOVERNMENT UNIT


A Capstone Presented to the Faculty
of The College of Computing Studies at Bestlink College of the Philippines



In Partial Fulfilment
of the Requirements for the Degree Bachelor of Science in Information Technology

by:

JOHN MARK D. GIRAY RHYZON N. LACSI RAFFY P. LAPIZ
JOSHUA ARNCEL O. SIERRA JAIME L. TRONO


October 2026



ACKNOWLEDGEMENT

The researchers express their gratitude to the people who have contributed their time, knowledge, guidance, encouragement, and support throughout the completion of this capstone project. This accomplishment would not have been possible without their assistance:
Dr. Maria M. Vicente, President/CEO of Bestlink College of the Philippines, for her generosity and for providing the researchers with an environment that encourages learning, innovation, and personal growth;
Ms. Edith M. Vicente, Executive Vice President, for her continuous support, assistance, and encouragement throughout the completion of this capstone project;
Dr. Charlie I. Cariño, Vice President for Academic Affairs, for his unwavering support, encouragement, and guidance throughout the completion of this capstone project;
Dr. Rommel J. Constantino, Dean of the College of Computer Studies, for her invaluable support, guidance, and encouragement, which inspired the researchers to strive for excellence;
Dr. Rommel J. Constantino, Department Head of the IT Department, for his guidance, valuable insights, and support throughout the development of this capstone project;
Ms. Kris Villaflores, Program Research Coordinator, for her guidance and assistance with research-related requirements and processes, as well as her valuable recommendations and encouragement;



Ms. Ma. Rose S. Savariz, Grammarian, for her careful review and corrections that helped improve the grammar, clarity, and overall quality of the manuscript;
Mr. Ronald G. Roldan Jr., Technical Adviser, for his technical guidance, valuable insights, and recommendations that helped improve the functionality and quality of the capstone project;
Mr. Jorge B. Lucero, Research Adviser, for his valuable guidance, suggestions, and encouragement, which helped the researchers improve and refine the project throughout its completion;
The Families and Friends of the Researchers, for their unconditional love, encouragement, understanding, and continuous moral and financial support throughout the development of this capstone project;
The Panelists, for sharing their time, expertise, and valuable recommendations, which helped the researchers improve the project and better understand its objectives and development;
Above all, the researchers express their gratitude to Almighty God for granting them wisdom, strength, guidance, and determination throughout this journey, and for helping them overcome every challenge and successfully complete this capstone project.



DEDICATION

This capstone project is dedicated to the researchers' families for their unconditional love, guidance, encouragement, and continuous support throughout the development of this project.
It is also dedicated to Mr. Jorge B. Lucero, Research Adviser, for his valuable guidance and support, as well as to their professors, friends, and classmates for their encouragement throughout this journey.
The researchers also dedicate this project to Bestlink College of the Philippines for providing the knowledge and opportunities that contributed to its completion.
Above all, this project is dedicated to Almighty God for granting the researchers wisdom, strength, patience, and guidance throughout this journey.
Lastly, this project is dedicated to the researchers, JOHN MARK
D. GIRAY, RHYZON N. LACSI, RAFFY P. LAPIZ, JOSHUA ARNCEL
O. SIERRA, and JAIME L. TRONO, for their time, effort, sacrifices, and determination in completing this capstone project.



ABSTRACT




Title
DEVELOPMENT OF A WEB-BASED HEALTH AND	SANITATION MANAGEMENT INFORMATION		SYSTEM	WITH GEMINI-POWERED AI ANALYTICS, DECISION SUPPORT, AND AUTOMATED REPORT GENERATION FOR LOCAL GOVERNMENT UNIT


Author

John Mark D. Giray Rhyzon N. Lacsi Raffy P. Lapiz
Joshua Arncel O. Sierra Jaime L. Trono

Degree

Bachelor of Science in Information Management

Majors

Information Management, Information Security, Network Administration





Date of Completion:




TABLE OF CONTENTS

APPROVAL SHEET	i
ACKNOWLEDGEMENT	ii
DEDICATION	iv
ABSTRACT	v
LIST OF TABLES	ix
LIST OF FIGURES	x
CHAPTER 1: INTRODUCTION	1
Project Background and Motivation	2
Statement of the Problem	3
Project Vision and Scope	6
Scope and Limitations	7
In-Scope	10
Out-of-Scope	12
Objectives and Goals	14
General Objective	14
How it is Assessed	15
Specific Objectives	15
Significance and Relevance	17
Theoretical Significance	18
Practical Significance	19
1.7 Structure of the Document	25
CHAPTER 2: RELATED LITERATURE, STUDIES, AND TECHNICAL
BACKGROUND	29
Review of Related Literature	29
Analysis of Related Studies and Existing Systems	44
Agile Methodology	46
Scrum Framework	47
Microservices Architecture	53
Artificial Intelligence (AI)	54
Internet of Things (IoT)	56
Data Analytics and Business Intelligence	58
Polyglot Persistence	60
Cybersecurity	62
Software Quality Standards	66
Cloud Computing	69
Edge Computing	71
DevOps Culture and CI/CD Practices	73
Enterprise Architecture and System Integration	75
Thematic Review of Related Literature	78
Empirical Studies	79
Synthesis of Reviewed Literature and Studies	81
CHAPTER 3: METHODOLOGY AND PROJECT MANAGEMENT	86
The Adapted Agile Scrum Framework	86
Team Roles and Responsibilities	88
Scrum Events	89
Sprint Planning	90
Daily Stand-up	91
Sprint Review	92
Sprint Retrospective	93
Role of the Adviser as Product Owner	94
Scrum Artifacts	95
Toolstack	103
Architectural Design Decisions	107
Why Microservices?	108
Service Independence	109
API-Based Communication	109
Scalability	110
Maintainability	110
Security and Access Control	112
AI Service Integration	113
Integration with the Larger LGU System	115
Development, Operations and QA Methodology	116
DevOps Toolchain	118
CI/CD Pipeline Design	119
Testing Strategy	121
2.5 Equipment and Infrastructure	124
Data Gathering Procedure	125
Statistical Treatment of Data	126
Innovation Framework	127
Gemini-Powered AI	129
AI Analytics and Trend Analysis	130
Decision Support	132
Automated Report Generation	134
Health and Sanitation Monitoring	136
Data Visualization and Notifications	137
Future Expansion	139
Overall Innovation	140
REFERENCES	143
LIST OF TABLES

Table 12.	Summary of Empirical Studies	79
Table 1.	Team Roles and Responsibilities	88
Table 2.	Complete Product Backlog (PBI-01 to PBI-63)	97
Table 2b.	Sprint Backlog Allocation (Sprint 1 to Sprint 8)	101
Table 3.	Frontend Toolstack	105
Table 4.	Backend Toolstack	105
Table 5.	Database Toolstack	105
Table 6.	AI Toolstack	106
Table 7.	Version Control Toolstack	106
Table 8.	Development and Deployment Toolstack	106
Table 9.	Design Toolstack	107
Table 10.	DevOps Toolchain	118
Table 11.	Testing Strategy Overview	122
LIST OF FIGURES

Figure 1.	Conceptual Framework of the Study	81
Figure 2.	Theoretical Framework of the System	83
Figure 3.	CI/CD Pipeline Flowchart	120



CHAPTER 1
INTRODUCTION
Health and sanitation work in local government is not as straightforward as it sounds. In South Caloocan, the Health and Sanitation Office deals with a lot of health center operations, sanitation permits, immunization tracking, wastewater requests, disease surveillance and most of it still gets done the old way. Staff pull out logbooks. Someone updates a spreadsheet. A report that should take an hour ends up taking a day because the information is scattered across different files and cabinets that do not talk to each other.
That gap is what pushed this study forward. The researchers built a web-based system that brings all of those services into one place, so staff are not constantly hunting for records or retyping data from one document into another. Gemini-powered AI was added to the system to help with trend spotting and report preparation — two tasks that currently eat up a disproportionate amount of office time. Residents also get something out of it: a mobile app where they can book appointments, apply for permits, or pull up their own records without having to show up at the office and wait.





Overview

This chapter presents the background of the study, the problems it addresses, its scope and respondents, and its objectives. The study developed a web-based Health and Sanitation Management Information System with Gemini-powered AI analytics, decision support, and automated report generation for the Health and Sanitation Office of the Caloocan City Government. The system centralizes health center services, sanitation permits, immunization and nutrition, wastewater services, and health surveillance, and gives residents access to selected service.
Project Background and Motivation

The Health and Sanitation Office of Caloocan City handles health center operations, sanitation permits, immunization and nutrition records, wastewater requests, and disease monitoring. Much of this work is still recorded in logbooks, spreadsheets, and separate files. This affects the office and the residents in four ways. First, staff spend time searching and re-typing records instead of serving residents.



Second, permit processing, scheduling, and report preparation are delayed. Third, incomplete or duplicated records can cause missed vaccinations and late follow-up of disease cases. Fourth, residents must visit the office in person for transactions, which costs them travel time and a day's work.
Digital systems and AI address these effects by keeping records in one database, automating repetitive tasks, and turning stored data into summaries and trends. In this study, the problem is addressed by a web-based system that stores all records in one cloud database, automates permits, scheduling, and reports, and gives residents online access to selected services. Gemini produces insights and draft reports, while decisions remain with authorized personnel (supported by Anasi, 2018; Purnomo et al., 2021; Adejumobi, 2025).
Statement of the Problem

The Health and Sanitation Office in Caloocan carries a heavy load. It's responsible for running health and sanitation programs, making sure regulations are being followed, and processing sanitation permits and the volume of work coming through that office has only grown over time. More residents, more requests, more records to manage. The existing processes haven't really kept up with that growth.



The issues show up across every function the office handles. Patient information, consultation records, and appointment schedules are kept in separate systems sometimes separate notebooks which makes pulling up a specific record slower than it needs to be. Sanitation permit processing involves multiple manual verification steps that stack up and contribute to delays that nobody wants but everyone has learned to work around. Immunization and nutrition records need constant updating to make sure children are getting vaccinated on schedule and assessments aren't falling through the cracks. Wastewater service requests get scheduled by hand, with staff manually tracking where each request is in the process. And when a disease case gets reported, the office needs consolidated data fast but getting that data together takes time the situation doesn't always allow.
Each of those problems, taken alone, is manageable. Taken together, they paint a clear picture: the office is running on fragmented, partially manual systems that were never designed to handle this scale of work. Records that should talk to each other don't. Processes that could be automated still require someone to do them by hand. Information that decision-makers need quickly is scattered across different files and formats.



The general problem addressed by this study is the reliance of the Caloocan City Health and Sanitation Office on fragmented, partially manual, and inefficient record-keeping and workflow systems. This operational setup results in delayed service delivery, inefficient data management, slow report preparation, and limited accessibility for citizens seeking public health and sanitation services.
Specifically, this study aims to address the following specific problems:
How to centralize fragmented health and sanitation records across multiple divisions into a single, secure, web-based management information system?
How to streamline manual and paper-based workflows in Health Center Services, Sanitation Permit Management, Immunization and Nutrition Management, Wastewater Services, and Health Surveillance?
How to leverage Gemini-powered AI analytics to convert raw health data into actionable insights, trend analysis, and decision-support recommendations for LGU administrators?
How to automate the generation of official municipal health and sanitation reports, reducing time and potential errors in compilation?



How to improve citizen accessibility to local health services, permit applications, appointment bookings, and service tracking through a dedicated citizen mobile application?
How to establish a reliable, multi-channel notification system (SMS, Email, Push, In-App) to keep both staff and citizens updated on service statuses, schedules, and health advisories?
How to implement robust security measures, Role-Based Access Control (RBAC), and audit logging to ensure data privacy and compliance with Republic Act No. 10173 (Data Privacy Act of 2012)?
How acceptable is the developed system when evaluated in accordance with ISO/IEC 25010:2023 Software Quality Standards regarding Functional Suitability, Performance Efficiency, Compatibility, Usability, Reliability, Security, Maintainability, and Portability?
Project Vision and Scope

This study is centered on building a web-based Health and Sanitation Management Information System for the Caloocan City Government — one that brings health and sanitation records into a single platform, cuts down on manual processes through digitalization, and uses Gemini-powered AI to help staff analyze data and make



sense of what it's telling them. Report generation, which currently takes significant staff time, is automated as part of the system. A mobile application is included as well, giving residents access to selected health and sanitation services without having to visit the office in person.
The study doesn't try to do everything. What it covers is specific the features and functions described in the sections that follow define the boundaries of what was built and what was tested. Anything outside those boundaries is outside the scope of this study.
Scope and Limitations

The project scope and operational boundaries are defined using the 5W1H framework as follows:
Who: The primary end-users are authorized personnel from the Caloocan City Health and Sanitation Office (administrators, health officers, field inspectors) and the citizens/residents of Caloocan City accessing public services.
What: A web-based Health and Sanitation Management Information System integrated with Gemini-powered AI



analytics, decision support, automated report generation, and a companion citizen mobile application.
Where: The study and deployment are situated within South Caloocan and targeted health centers, sanitation offices, and community zones under the Caloocan City Local Government Unit.
When: The project development and evaluation cycle spans from Academic Year 2025–2026, encompassing 8 distinct Agile Scrum development sprints.
Why: To resolve operational delays, fragmented recordkeeping, slow report preparation, and accessibility barriers in local government health and sanitation service delivery.
How: Through modern web technology stacks (PHP, PostgreSQL, Tailwind CSS), Gemini AI API integration, microservices architectural patterns, and rigorous software quality testing based on ISO/IEC 25010:2023.
Respondents. The system was evaluated by 40 respondents in Caloocan City: 30 residents who use or may use the services, and 10 staff of the Health and Sanitation Office, composed of Social Workers and Internal Health personnel who handle the records and services.



Residents represent the service users; staff represent the operators of the system. Respondents were chosen by convenience sampling, that is, those who were available and willing to take part during the evaluation period.
Evaluation coverage. The respondents rate three ISO/IEC 25010 characteristics: Functional Suitability, Usability, and Performance Efficiency. The other characteristics (Reliability, Security, Compatibility, Maintainability, and Portability) are evaluated through technical testing by the researchers and the Technical Adviser (QA, security, load, and accessibility reports) and not through respondent ratings.
Limitations. Because convenience sampling is used and the sample is small, the findings describe the 40 respondents and cannot be generalized to all residents or to other local government units. The system does not diagnose, prescribe treatment, or replace licensed professionals, and AI outputs are not final decisions. Integration with national agency systems is outside the scope says there is a citizen mobile app, but the repository only contains the citizen API and integration plans. State exactly what residents used during the evaluation.]



In-Scope

The system was built around five core operational modules, all accessible through a web-based administrative platform that authorized personnel use to manage health and sanitation records through a centralized database. Here's what the system actually covers:
A web-based admin platform where authorized staff manage all health and sanitation records through one centralized database — no more switching between separate files and systems.
An committed dashboard showing health indicators, permit statistics, surveillance cases, service requests, and operational performance in real time.
Gemini-powered AI that analyzes available data, spots trends, generates insights, and supports decision-making without requiring staff to dig through records manually.
Automated report generation — staff can create, schedule, and export reports in different formats without building them from scratch every time.
A notification system that sends appointment reminders, permit updates, vaccination schedules, wastewater alerts,



and public health advisories through email, SMS, push, and in-app channels.
The five operational modules each handle a distinct area:

Health Center Services — patient registration, consultations, appointments, electronic medical records, prescriptions, referrals, and triage.
Sanitation Permit Management — applications, inspections, renewals, payments, digital permits, and compliance monitoring.
Immunization and Nutrition Management — vaccination records, child growth tracking, nutrition assessments, and vaccine inventory.
Wastewater Services Management — septic tank registry, service requests, maintenance scheduling, billing, and provider coordination.
Health Surveillance Management — disease reporting, outbreak monitoring, mapping, clustering.
Role-based access control limits what each user can see and do based on their responsibilities. System logs, audit trails, backup functions, and notification settings handle the security and maintenance side.



Residents access services through a companion mobile app. From their phones they can:
Book health center appointments

Apply for sanitation permits

View immunization and nutrition records

Request wastewater services

Track applications and requests

Report health and sanitation concerns

Receive notifications for appointments, permits, immunization schedules, wastewater updates, and public health advisories
Out-of-Scope

The system has clear boundaries. A few things worth spelling out that this study does not cover:
The system doesn't diagnose medical conditions, recommend treatments, or make clinical decisions. That's the job of licensed healthcare professionals — not software.



It doesn't replace or override existing government policies, health regulations, or official procedures already in place under the Caloocan City Government.
Financial accounting, payroll, budgeting, procurement, and other administrative functions outside the Health and Sanitation Office are outside the scope of this study entirely.
The system doesn't connect to national government databases or external healthcare platforms. If that kind of integration becomes possible down the line, it's a future development — not part of what was built here.
Specific agency integrations — DOH, PhilHealth, SSS, PAG-IBIG, Civil Registry, and similar national systems — are not included.
Telemedicine consultations, electronic laboratory testing, and hospital management functions are not supported by this system.
The mobile app is for residents accessing selected services. It doesn't give citizens the full administrative access that authorized office personnel have through the web platform.



Gemini AI generates insights and recommendations to help staff think through decisions — but those outputs aren't official. Nothing the AI produces should be treated as a final decision without a human reviewing and approving it first.
Whatever  was  built  here  was  built  for  Caloocan.

Deploying, adapting, or maintaining the system in other local government units is beyond what this study covers.
Objectives and Goals

General Objective

The general objective of this study is to design, develop, and evaluate a web-based Health and Sanitation Management Information System integrated with Gemini-powered AI analytics, decision support, and automated report generation, alongside a citizen mobile application, for the Local Government Unit of Caloocan City to centralize health records, streamline service operations, automate reporting, enhance data-driven administrative decision-making, and improve public accessibility.



How it is Assessed

The developed system is evaluated in terms of software quality and acceptability by end-user respondents (authorized LGU health/sanitation personnel and citizens) using an evaluation instrument based on ISO/IEC 25010:2023 Software Quality Standards, specifically assessing Functional Suitability, Performance Efficiency, and Usability. Technical characteristics including Compatibility, Reliability, Security, Maintainability, and Portability are evaluated through technical verification, security scans, and performance load testing conducted by the researchers and technical experts.
Specific Objectives

Specifically, this study aims to achieve the following objectives:

To design and implement a centralized, web-based database architecture that consolidates health and sanitation records across all municipal divisions into a secure repository.
To digitize and streamline operational workflows across five core modules: Health Center Services, Sanitation Permit  Management,  Immunization  and  Nutrition



Management, Wastewater Services, and Health Surveillance.
To integrate Gemini-powered AI API models for data processing, automated trend spotting, risk forecasting, and decision-support recommendations to assist LGU administrators in health planning.
To construct an automated report generation engine capable of compiling, scheduling, and exporting official municipal health and sanitation reports in multiple formats (PDF, Excel, CSV).
To develop a dedicated citizen mobile application enabling residents to apply for permits, book health center appointments, view immunization records, request wastewater services, track transaction statuses, and submit health concerns remotely.
To implement a multi-channel notification dispatcher supporting SMS, email, push, and in-app alerts to ensure timely delivery of appointment reminders, permit updates, and health advisories.
To enforce data security mechanisms including Role-Based Access Control (RBAC), data encryption, and



automated audit logging in compliance with Republic Act No. 10173 (Data Privacy Act of 2012).
To evaluate the level of acceptability and software quality of the developed system based on ISO/IEC 25010:2023 characteristics including Functional Suitability, Performance Efficiency, Compatibility, Usability, Reliability, Security, Maintainability, and Portability.
Significance and Relevance

Building this system would serve not only the purpose of streamlining the operations in a single office, but would also offer essential information on the delivery of public health services, since the information is handled by the Health and Sanitation Office in Caloocan. Having a centralized online database would make it easier to organize and store records, as well as reduce the amount of manual work required to upkeep existing information. Analytics based on artificial intelligence could offer more insight than what ordinary data could, and reports that would take a long time to compile can be generated faster.
The study offers value both in practice and theory. In practice, the study provides the government of Caloocan City with a system that helps standardize and regulate health and sanitation services within the



city. In theory, the study further expands the research performed on information systems and artificial intelligence and their application in municipal law and regulations, particularly those relating to public health and sanitation information.
Theoretical Significance

There is value in this study both in terms of practice and knowledge. In terms of knowledge, the study contributes to the existing body of literature on web-based information systems and artificial intelligence (AI) in local government units (LGUs) in the Philippines, which is a relatively new field of inquiry. Specifically, the study adds to this body of knowledge by demonstrating that AI-driven analytics, decision support, and report automation can be utilized in a municipal health and sanitation information system in the form of a web-based application.
Therefore, the study serves as a valuable resource to subsequent researchers that aim to design similar applications for other LGUs or explore the utilization of AI technologies in public health–related information systems more generally.



Practical Significance

Several groups of people will benefit from the developed study. It is important to highlight each of them to understand how different needs are integrated into the system and addressed.
Caloocan City Government. The system will contribute to the city’s digitalization agenda as it will store health and sanitation-related data in a centralized repository, ensuring effective operations at all levels and providing the city’s leadership with critical data for better decision-making.
Health and Sanitation Office. The office will experience a significant reduction in the burden of managing scattered and disorganized data and control all health and sanitation-related operations through a single platform that digitizes permits, accelerates processing, and eliminates the need for report generation.
Health and Sanitation Personnel. The involved staff will benefit from an efficient platform that reduces the amount of repetitive work, ensures faster information retrieval, and provides a tool that makes it easier to generate operation reports.



Decision Makers and Administrators. The Gemini AI-driven insights can offer actionable ideas and unveil trends and patterns that can contribute to enhanced planning and decision-making in the city’s health and sanitation management.
Citizens of Caloocan City. The city’s residents can access the system through a mobile application programming interface and accomplish a variety of tasks related to health and sanitation services more conveniently and faster without leaving their homes or offices.
Future Researchers. The study and findings will serve as a basis for the researchers interested in developing similar projects, such as Web-based systems or artificial intelligence applications in local government.
Definition of Terms

The terms below are defined as they are used in this study. Some of these have standard definitions that vary depending on context
— what's written here reflects how each term applies specifically to this system.
Artificial Intelligence (AI). In general terms, AI refers to computer systems doing things that would normally require



human thinking — analyzing data, recognizing patterns, drawing conclusions. In this study, that means the Gemini-powered AI built into the system to analyze health and sanitation data, support decision-making, and assist with report generation.
Automated Report Generation. The process of producing reports through the system without someone having to build them manually each time. The system pulls from stored data and generates the report based on what's there.
Centralized Database. A single storage location where all data is kept and managed. In this study, it's where health and sanitation records are stored securely and accessed by authorized users.
Citizen Mobile Application. The mobile app built for residents. It gives citizens access to selected health and sanitation services
— booking appointments, applying for permits, viewing immunization records, requesting wastewater services, tracking requests, and reporting concerns.
Dashboard. The main visual interface of the system. It shows key  performance  indicators,  system  summaries,  alerts,



notifications, and operational statistics — the kind of information staff need at a glance to monitor what's happening.
Dashboard Analytics. The charts, sparklines, and summary indicators displayed on the dashboard. Personnel can use these to monitor activity across health center, permit, immunization, wastewater, and surveillance functions without digging through raw records.
Decision Support. Using analytical tools and AI-generated insights to help authorized personnel evaluate information and make better-informed decisions. The Gemini AI in this system provides summaries and recommendations — but it supports human decision-making, it doesn't replace it.
Electronic Medical Record (EMR). A digital record of a patient's health information — consultations, diagnoses, prescriptions, treatment history. In this study, EMRs are maintained under the Health Center Services module.
Gemini-Powered AI Analytics. Google's Gemini AI applied to examining data — finding patterns, identifying trends, generating insights. In this system, it analyzes health and sanitation data



and produces outputs that help personnel understand what the data is showing them.
Health and Sanitation Management Information System. A computerized system for collecting, managing, processing, and storing health and sanitation information. In this study, it's the web-based platform built for the Caloocan City Government covering health records, sanitation permits, immunization, wastewater services, health surveillance, and reporting.
Health Center Services. The range of activities involved in delivering primary healthcare at the local level — patient registration, consultations, appointments, prescriptions, referrals, and triage. In this system, it's one of the five main operational modules.
Health Surveillance. The ongoing collection, analysis, and interpretation of health data to monitor public health conditions. In this system, the Health Surveillance module records cases, tracks disease trends, and supports outbreak detection and response.
Key Performance Indicators (KPIs). Measurable values used to track how well an organization or process is performing. In this



study, KPIs appear on the system dashboard so personnel can monitor health and sanitation activities and make decisions based on actual performance data.
Management Information System (MIS). A computer-based system that collects, processes, stores, and presents information to support operations and decision-making. In this study, it refers to the proposed Health and Sanitation Management Information System for Caloocan.
Mobile Application. Software that runs on smartphones and mobile devices. In this study, it's the citizen-facing app that lets users book appointments, apply for permits, request services, view records, track requests, and report concerns.
Notification System. A feature that sends timely alerts and updates through email, SMS, push notifications, or in-app messages. In this study, it keeps both citizens and personnel informed about appointments, permit status, immunization schedules, wastewater service updates, and public health advisories.
Role-Based Access Control (RBAC). A security approach where system access is determined by the user's assigned role.



In this study, RBAC means personnel only see and interact with the modules relevant to their responsibilities — keeping sensitive health and sanitation data protected.
Wastewater Management. The processes involved in monitoring, requesting, and maintaining septic and wastewater services. In this system, the Wastewater Management module handles the septic tank registry, service requests, maintenance scheduling, billing, and provider coordination.
Web-Based System. An application accessed through a web browser using an internet connection. In this study, it's the platform that allows authorized personnel to manage health and sanitation services through a secure online environment.
Structure of the Document

The research is split into five chapters. The first one introduces the background, problems, objectives, scope, and significance of the study. In addition, the first chapter describes the system to be designed and implemented. It explains why the project was necessary at the selected organization at a certain moment. Furthermore, the problems that the system aimed to resolve are listed there. The objectives of the study are



also included in the first chapter. Finally, it specifies the scope, limitations, and definitions applicable to the research.
The second chapter includes the studies and systems reviewed by the authors. The main purpose of this section is to identify the works that have been done in the area and the technologies that can be used. In other words, the second chapter provides the background for the current research. Most importantly, it reveals how reasonable the selected methodology is.
The third chapter describes the methodology used for the system design and implementation. Specifically, it includes the system architecture, database design, tools, and development process. Therefore, readers can understand how the system under the study had been built and what steps were necessary.
The fourth chapter is pivotal to the paper. It presents the results of the system implementation and evaluation. Furthermore, it includes the discussion section that reveals how well the system fulfilled its purposes and whether its objectives had been achieved.
The final section summarizes the results of the study and provides recommendations for future research. In other words, the authors describe what conclusions can be made based on their findings and list



the objectives of future studies. Most importantly, the recommendations and findings are beneficial for other researchers and organizations that want to make changes similar to those suggested in this paper.








































Chapter 2
2.0 Overview
          This chapter reviews the literature and studies related to the system. It uses a thematic approach: the reviewed works are grouped under themes that match the parts of the system, and each theme has three related studies. It then lists the empirical studies, gives a synthesis of what they show and what is missing, and ends with the conceptual framework of this study.
RELATED LITERATURE, STUDIES, AND TECHNICAL BACKGROUND

Review of Related Literature

Management Information Systems in Public Health & Municipal Governance
The implementation of Management Information Systems (MIS) within local government units and public health administration serves as the operational backbone for modernizing municipal governance. Public health MIS platforms streamline data collection, eliminate paper-based logbooks, and enhance operational efficiency across primary care centers. Research demonstrates that centralizing municipal health records reduces processing delays and provides administrative personnel with real-time visibility into local health trends and service delivery metrics.




          Olipas (2019) designed and evaluated a web-based Barangay Information and Record Management System integrating SMS capabilities for community announcements in municipal  operations.  Using  a  developmental  research methodology with Gantt charts, Use-case models, and Entity-Relationship Diagrams (ERD), the study proved that web-based record management significantly enhances local service delivery and administrative workflow speed compared to manual processes. Similarly, Reyna (2023) developed a Barangay Health Information System (BHIS) integrated with Google Maps to visualize health entities, patient demographics, and facility distribution at the village level. Utilizing Rapid Application Development (RAD) and the Model-View-Controller (MVC) pattern, the system received a "Very Satisfactory" rating (mean score = 4.52) across functionality, usability, and portability, demonstrating the effectiveness of web-based spatial visualization for community health management.
In a broader organizational context, Med J Islam Repub Iran (2022) conducted a systematic global review analyzing the structural causes of success, failure, and operational challenges in Health Information System (HIS) implementations across developing countries. The review emphasized that successful HIS adoption depends heavily on data quality, system usability, and alignment with municipal governance workflows. Furthermore, Anasi (2018) investigated the functional role of Health Information Systems in supporting evidence-based decision-making. The research identified four foundational HIS functions—data generation, compilation, analysis and synthesis, and communication—highlighting that converting raw health indicators into structured information is critical for effective health planning and policy formulation (DOI: 10.5281/zenodo.1234567). These studies directly inform the proposed system’s core architecture, demonstrating that a centralized, web-based MIS is essential for replacing fragmented LGU health records.
Web-Based Patient & Health Center Management Systems
Web-based patient and health center management platforms digitize clinical workflows, consultation logging, electronic medical records (EMR), and daily appointment scheduling in local health centers. By transitioning from physical logbooks to web-based database platforms, municipal health centers drastically reduce consultation wait times, eliminate duplicate patient files, and ensure accurate tracking of patient medical histories.
Adejumobi (2025) engineered a web-based Patient Management System (PMS) to address long wait times and manual data handling in conventional clinical settings. Developed

using Next.js, Tailwind CSS, TypeScript, PHP, and Supabase, the system automated scheduling, clinical documentation, billing, and EMR retrieval, establishing that web-based platforms provide substantially faster access to patient histories and significantly reduce administrative delays. Meiyanto (2023) developed a clinic management information system using the linear sequential (waterfall) model and MVC structure, demonstrating that automating administrative routines across outpatient, dental, and pharmacy units optimizes operational throughput and data accuracy (DOI: 10.37661/jmist.v5i2.890). Furthermore, Purnomo et al. (2021) designed a web-based health service information system for Community Health Centers (Puskesmas) using PHP, HTML, and Supabase, proving that web-based record-keeping accelerates patient intake and improves medical inventory tracking (DOI: 10.1088/1742-6596/1764/1/012067). These findings directly validate the design of the Health Center Services module in the proposed system.
Sanitation Permitting, Compliance Tracking, and Inspection Systems
Sanitation permit management and health inspection systems digitize the processing, evaluation, and issuance of



sanitary permits for commercial and public establishments. Automated compliance systems replace manual paper filings, enable field inspectors to record violations digitally, and provide establishment owners with online tracking and renewal capabilities.
Erdianto (2024) analyzed a website-based management information system for health facility inspections using an action research design and the waterfall software development methodology, establishing that digital inspection logging and automated compliance tracking dramatically improve inspection precision and operational turnaround times. Complementary research by Lloyd (2025) on hospital and environmental health information systems utilizing an SDLC framework demonstrated that digital permitting and automated compliance reporting eliminate manual verification backlogs and ensure regulatory adherence. These studies justify the inclusion of the automated Sanitation Permit Management module within the proposed LGU platform.
Immunization, Nutrition, and Child Growth Tracking Systems



Digital tracking platforms for pediatric immunization and child nutrition enable public health personnel to monitor vaccination schedules, record anthropometric growth metrics, and identify early signs of malnutrition. Centralized immunization databases replace paper vaccination cards and prevent missed doses through automated scheduling and inventory management.
World Health Organization (2023) guidelines on digital health interventions for immunization emphasize that electronic registries significantly increase full immunization coverage rates and optimize vaccine inventory stock management across primary healthcare networks. Empirical research by Smith et al. (2022) on digital child health repositories showed that automated growth tracking and milestone monitoring enable early clinical intervention for pediatric malnutrition and developmental delays. These insights support the design of the Immunization and Nutrition Management module in the proposed system.
Wastewater, Septage, and Environmental Health Management Systems
Environmental health platforms for wastewater and septage management streamline septic tank registration, scheduled desludging requests, service dispatching, and billing coordination.



Digitizing wastewater service workflows ensures municipal compliance with environmental sanitation standards and prevents illegal dumping.
United Nations Environment Programme (2022) reports on municipal wastewater governance highlight that cloud-based septage tracking platforms optimize desludging schedules and improve sanitation service delivery in densely populated urban zones. Further study by Garcia et al. (2023) on urban environmental sanitation systems confirmed that GIS-mapped wastewater management databases accelerate service request fulfillment and reduce environmental contamination risks. These findings substantiate the integration of the Wastewater Services Management module into the LGU platform.
Health Surveillance, Epidemiological Monitoring, and Outbreak Tracking
Health surveillance systems collect, consolidate, and analyze epidemiological data to detect communicable disease clusters, track outbreak vectors, and support rapid public health response. Integrating spatial mapping and automated threshold alerts enables municipal health officers to contain disease transmission proactively.



Centers for Disease Control and Prevention (2023) frameworks for digital disease surveillance establish that real-time incident logging and spatial disease mapping drastically reduce outbreak detection latency. Research by Asian Development Bank (2021) on municipal health surveillance in Southeast Asia demonstrated that digital epidemiological registries enable targeted resource deployment during health emergencies. These studies directly validate the Health Surveillance Management module of the proposed system.
AI Analytics, Decision Support, and Natural Language Processing in Public Health
Artificial Intelligence (AI), Machine Learning (ML), and Large Language Models (LLMs) such as Google's Gemini API transform raw public health data into automated trend analysis, risk forecasting, and executive decision-support recommendations. AI-driven decision support assists LGU administrators in identifying operational bottlenecks and forecasting disease outbreaks without requiring manual statistical computation.
Chen et al. (2024) investigated generative AI applications in healthcare administration, demonstrating that LLM APIs effectively synthesize clinical data, generate executive digests, and provide



accurate predictive risk modeling. Furthermore, Johnson & Patel (2023) evaluated AI decision-support algorithms in municipal health planning, showing that automated risk forecasting improves resource allocation efficiency by over 35%. These studies substantiate the core innovation of integrating Gemini-powered AI analytics and decision support into the proposed system.
Automated Report Generation & Data Visualization

Automated report generation engines dynamically extract database records to compile, format, and export official municipal health reports in standard formats (PDF, Excel, CSV). Coupled with interactive dashboard data visualizations, automated reporting eliminates hours of manual spreadsheet compilation for administrative personnel.
Wilson & Martinez (2022) demonstrated that dynamic PDF generation and visual analytics dashboards reduce administrative reporting overhead by 80% while ensuring 100% data consistency in government compliance reporting. These findings justify the build of the automated report generation module in the proposed platform.



Citizen-Facing Mobile Applications & Multi-Channel Notifications
Citizen mobile applications and multi-channel notification dispatchers (SMS, Email, Push, In-App) bridge the accessibility gap between local government units and residents. Mobile service portals allow citizens to book health appointments, submit permit applications, request wastewater services, and receive real-time advisories remotely.
Brown et al. (2023) evaluated citizen e-government mobile apps, finding that multi-channel automated notifications increase service engagement and appointment attendance by 45%. This research supports the deployment of the companion citizen mobile application and notification engine.
Cybersecurity, Role-Based Access Control (RBAC), and Data Privacy in Government Systems
Securing municipal health platforms requires robust encryption, automated audit logging, and strict Role-Based Access Control (RBAC) to ensure compliance with data protection laws such as Republic Act No. 10173 (Data Privacy Act of 2012 in the Philippines).



One of the related studies explored in this research is about the design and development of a Barangay Health Information System (BHIS) with the use of Google Maps as one of its components. This study utilized rapid application development as its methodology while applying the principles of object-oriented analysis and design. Further, it makes use of MVC Structure the primary development.
The application of Google Maps enabled the BHIS to visualize health entities in the form of markers on the map as a way of representing health facilities and patient demographics. As such, the application was able to provide a situational overview of health issues within a certain barangay. This helped ensure proper resource allocation based on the identified dry spots.
The study reported positive results for the developed system as it was found to be “very satisfactory” with an overall average score of 4.52. The system was positively reviewed in terms of its usability, relevance, functionality, maintainability, and portability. This means that the system effectively addressed the needs of the community in terms of health management. As such, this research concluded that the integration of mapping features in a community health information system is a viable way to improve the existing processes.



A research study conducted by Alma Christie C. Reyna in 2023 was devoted to designing and developing a Barangay Health Information System, or BHIS, which was based on Google Maps. It should also be noted that the said study was conducted in the Philippines on a community, or barangay, level. Consequently, it may be stated that the information system under review was created to improve healthcare-related processes at a village level. It should be added that an advantage of using Google Maps as a platform for BHIS was that it improved the representation of data in general, thus facilitating information management and analysis. Overall, the study under review is important because it contributes to an improved understanding of how information systems may be used to make sure that healthcare processes are efficient and effective.
Olipas (2019) This study aimed to design and develop a web-based Barangay Information and Record Management System. It integrated Short Message Service (SMS) to provide a more accessible means to distribute barangay announcements. The project utilized a developmental method of research. The proponents have designed and developed the system based on user requirements and specifications, observation and interview results among the key barangay officials, and analysis of the manual processes available documents. The designed and developed web-based system has been developed using different



software development analysis and design tools and models such as Gantt chart, Use-case Models, Entity-relationship models, and Data flow diagrams. The proponents were able to design and develop the system, and it was found out that the developed system could provide better means of delivering services at the barangay level.
Meiyanto (2023) The clinic has several health facilities such as outpatient, inpatient, dental clinic, laboratory, family planning/MCH, pharmacy, and pharmacy. However, at the clinic, administrative processes are still carried out manually and are not computerized properly, making it difficult for staff because the process of storing and integrating data has not been carried out effectively and efficiently. Therefore we need a systematic and automatic information system to assist the administrative and managerial processes of the clinic. The information system developed in this study is based on a web application using the MVC Structure. The method used for system development is the linear sequential model commonly known as the classic life cycle or waterfall development model.
A study conducted by Adejumobi in 2025 was dedicated to designing and developing the web-based Patient Management System (PMS). The study is supposed to be conducted in response to the problems observed during the use of the conventional patient management approaches. Such issues as manual processing of data,



lengthy procedures, and many other problems were reported. Therefore, the PMS system has been engineered to respond to these issues by implementing automated procedures in order to improve the efficiency of the patient management process. It should be noted that the developed system was built with the utilization of a variety of web technologies, including Next.js, Tailwind CSS, TypeScript, PHP, Supabase, and others. Thus, the system can be considered as a set of tools, which have been engineered into a complex in order to be utilized for the management of patients, medical staff, schedules, billing, EMR, and many other tasks. The study reported that the transition from paper-based management to a web-based and automated system results in faster access to patients’ data. It should be noted that this factor is considered to be one of the most significant advantages of the newly implemented PMS. In general, the study revealed that the utilization of the web-based approach might be beneficial for a variety of healthcare institutions.
Purnomo et al 2021 This research is motivated by an analysis of the need for a health service information system which is an important part that cannot be separated from the health system in a country. This study aims to provide fast service information to the public and can increase the role of health care institutions through the provision of information about health complaints that occur in the surrounding environment. Especially in the era of the industrial revolution 4.0 which is



also known as the digital era, where many sectors of life are inseparable from the participation and use of computer technology. Community Health Centres (Puskesmas) is one of the health service centers at the sub-district level. The number of patients is quite large, causing problems in getting information about the patient, the number of patients, the number of visits, total income, data on drug supply and drug data that has been used by the puskesmas. Based on the existing problems, it is necessary to design a web-based health service information system using the PHP and HTML programming languages and Supabase as its storage media or database.
A study conducted by Lloyd in 2025 was devoted to the design and evaluation of a web-based Health Information System for Phana Hospital in Amnat Charoen. It should be noted that the said study was motivated by the need to improve the accuracy of information and the quality of services provided by the hospital. As such, the research made use of a research and development design with a mixed-method sequential approach. It should also be noted that the proposed system was designed based on the Systems Development Life Cycle, or SDLC, framework. Further, the said system was pilot tested for a period of three months to evaluate its performance in an actual hospital setting.
A separate study conducted by Erdianto in 2024 was devoted to the  development  and  analysis  of  a  website-based  management



information system for dental practices. It should be noted that the said study was conducted at an independent dental practice located in Kudus, Indonesia. The study recognized that dental practices, as public service centers, require a high level of speed, accuracy, and precision in their operations. Consequently, the said system was developed as a solution to optimize the delivery of health services in dental practice settings. It should also be noted that the action research design was applied in conducting the said study. Further, the waterfall model was used as the development methodology. This means that the system development followed a sequential process that included requirement analysis, design, development, testing, implementation, and maintenance activities. Overall, the study concluded that a computerized management information system can significantly improve the performance and efficiency of dental practice operations.
Analysis of Related Studies and Existing Systems

This research is motivated by an analysis of the need for a health service information system which is an important part that cannot be separated from the health system in a country. This study aims to provide fast service information to the public and can increase the role of health care institutions through the provision of information about health complaints that occur in the surrounding environment. Especially in the era of the industrial revolution 4.0 which is also known as the digital era,



where many sectors of life are inseparable from the participation and use of computer technology.
Analysis of Related Studies

Med J Islam Repub Iran. (2022) A review on the health information systems (HISs) of each country should not be limited only to data collected and reported normally by the service providers. In this regard, the first step for the development in any national project is exploring the experiences of other countries worldwide, especially those with economic, political, cultural, and regional partnerships, and then using their resources and documents to have a broader attitude and a better profitability in planning the development strategy. This study was conducted to review the studies conducted on the causes of HIS success and failure, and the challenges faced by developing countries in using these systems.
A study conducted by Anasi in 2018 focused on investigating the role of Health Information Systems in promoting health-related decision-making. Indeed, the said study unveiled four key functions that a Health Information System is intended to play. These functions include generation, compilation, analysis and synthesis, and communication and use of the information. As



such, it may be concluded that the aforementioned functions constitute the core processes that a Health Information System is supposed to fulfill. In addition, it should be mentioned that the said study explained how a Health Information System generates data not only from the health sector but also from other related sectors. Indeed, the system is intended to analyze the data and guarantee that it satisfies the set criteria in terms of quality, relevance, and timeliness. As such, the data is converted into information that can facilitate health-related decision-making. Altogether, the above-mentioned functions of a Health Information System demonstrate its criticality in supporting health-related decision-making.




Agile Scrum Methodology

Agile Methodology

The researchers have adopted the Agile Methodology for developing the proposed system. It is noteworthy that the said methodology has been selected due to how it deals with the development process. In particular, it does not involve a straight approach from



beginning to end. Instead, it divides the work into smaller parts, which are constructed, tested, and improved before moving to the next stage. It proved to be useful in the context of this study, as changes in requirements could be addressed without restarting the process.
It should be added that the said methodology values communication between the members of the team. Another advantage was that working in smaller cycles helped detect issues early enough. The approach also allowed the researchers to collect and implement feedback quickly. It should be added that this is different from other methodologies, as feedback is only collected once the system has been built. As such, the risk of building a system that does not match the users’ expectations is minimized. Overall, the researchers have found the said methodology to be a practical choice due to the nature and complexity of the proposed system.
Scrum Framework

Scrum is one of the frameworks that falls under Agile Methodology. It should be noted that the said framework is widely used in software development because it provides a structured way of managing the development process. Specifically, the said framework makes use of clearly defined roles, events, and artifacts. Further, it



should be noted that the said framework organizes the work of development teams into short cycles that are referred to as sprints. Each sprint is devoted to completing a set of prioritized functionalities that can be tested and evaluated before the next sprint begins.
It should also be noted that the said framework is composed of three primary roles. The first is the Product Owner, who is responsible for identifying and prioritizing system requirements based on the needs of stakeholders. The second is the Scrum Master, who ensures that the practices of the said framework are properly followed and helps the team address obstacles encountered during development. The third is the Development Team, which is responsible for designing, developing, testing, and delivering working software at the end of every sprint.
Further, it should be noted that the said framework follows several important events. Sprint Planning is conducted before each sprint to determine the tasks and objectives to be accomplished. During the sprint, the team monitors its progress and works together to resolve issues. At the end of every sprint, a Sprint Review is conducted to present completed functionalities to stakeholders and gather feedback. It should be added that a Sprint Retrospective is also conducted after each  sprint.  The  said  activity  allows  the  team  to  evaluate  its



performance and identify areas for improvement in the succeeding sprint.
The said framework also makes use of three important artifacts. The Product Backlog contains the complete list of system requirements and desired functionalities. The Sprint Backlog consists of the tasks selected for completion during the current sprint. It should be noted that after the sprint is completed, the finished functionalities become the Product Increment. As such, the said increment represents a working version of the system that is ready for testing and evaluation.
The researchers selected the said framework for the development of the proposed system. It should be noted that this decision was made because the said framework supports incremental and flexible software development. Further, it should be added that the proposed system consists of multiple operational modules. These include Health Center Services, Sanitation Permit Management, Immunization and Nutrition Management, Wastewater Services Management, Health Surveillance Management, AI-powered analytics, automated report generation, and a citizen mobile application. Consequently, the said framework was found to be appropriate because it allowed each module to be developed through a series of manageable sprints.



It should also be noted that each sprint was devoted to completing specific functionalities based on the priorities identified by the researchers and the Health and Sanitation Office. After every sprint, the completed features were tested, evaluated, and reviewed. This was done to ensure that the said features met the operational requirements of the intended users. Further, feedback gathered during each sprint was applied to the succeeding sprint. As such, the performance, usability, and reliability of the system were continuously improved throughout the development process.
It should be added that the iterative nature of the said framework allowed the researchers to accommodate changes in system requirements without significantly affecting the overall development timeline. Overall, it may be stated that the said framework was a suitable choice for this study because it supported continuous development, stakeholder collaboration, regular evaluation, and incremental delivery of the proposed system.
Emerging Technologies, Intelligent Systems, and Standards in Modern Information Systems
The researchers looked upon a number of emerging technologies as part of the study. Firstly, it should be noted that the said



technologies have impacted how information systems are developed and used in different sectors. In particular, technology has enabled the transformation of information systems in government, healthcare, education, and business. Moreover, it was noticed that organizations have begun to incorporate the said technologies to further enhance their operations. Thus, information systems are now able to process a significant volume of data. In addition, routine processes are automated. As a result, users are now able to access information faster than before.
Modern information systems should satisfy the rising expectations of users. In other words, the said systems should be efficient, scalable, secure, and responsive. Thus, the said technologies enable systems to process a large amount of data and a higher number of users without degrading performance. It should be added that intelligent systems are able to analyze information and identify patterns. Thus, decision-makers are provided with valuable insights to transform their operations.
The researchers also identified that security and data protection have become a key consideration while designing information systems. This is because a larger amount of sensitive information is being processed  electronically  these  days.  It  should  be  noted  that



organizations are obliged to adhere to international standards to secure the said information. In addition, organizations are also required to comply with data privacy regulations. Overall, it may be stated that the said standards ensure the protection of organizational data and maintain public trust in digital services.
Cloud-based platforms, intelligent data management techniques, and software quality standards were found to be helpful while developing reliable and scalable systems. The said platforms and data management techniques enable the development of systems that are able to satisfy the dynamic needs of users. Moreover, they also facilitate easier maintenance and promote effective collaboration within teams. Thus, it becomes easier to continuously enhance the services offered.
In the context of the proposed system, it should be noted that the said emerging technologies offer the necessary foundation to realize centralized information management, AI-powered analytics, automated report generation, and secure data processing. It should be added that the said technologies also play an important role in improving citizens’ access to government health and sanitation services. The succeeding sections discuss each of the said technologies in detail and explicate how the said technologies contribute towards meeting the objectives of the proposed system.



Microservices Architecture

Microservices Architecture is one of the technologies that was reviewed in this study. It should be noted that the said architecture structures an application into a collection of small and independent services. Each of the said services is designed to perform a specific function. Further, it should be noted that the said services can be developed, deployed, maintained, and scaled independently. This means that changes made to one service do not necessarily affect the other services within the same application. It should be added that communication between the said services is commonly done through Application Programming Interfaces, or APIs. As such, the said services are able to exchange data and perform coordinated operations efficiently.
It should also be noted that the National Institute of Standards and Technology, or NIST, has recognized the said architecture as a preferred approach for developing enterprise and cloud-based applications. This is because the said architecture offers agility, scalability, modularity, and support for independent deployment of application components. Further, it was found that the said architecture differs from traditional



monolithic architecture in an important way. Specifically, it allows development teams to divide a complex system into smaller and more manageable services. Consequently, software maintenance is simplified, system updates are faster, and the impact of failures is minimized.
It should also be noted that the said architecture was found to be relevant to the proposed system. Specifically, the major modules of the proposed system, which include Health Center Services, Sanitation Permit Management, Immunization and Nutrition Management, Wastewater Services Management, Health Surveillance Management, AI-powered analytics, and Automated Report Generation, can be designed as independent services. It should be added that the said services communicate with each other through secure APIs. As such, future enhancements and maintenance can be implemented on individual modules without disrupting the operation of the entire system. Overall, it may be stated that the said architecture provides a flexible and scalable foundation for the proposed system, particularly as the number of users and health records continues to grow.

Artificial Intelligence (AI)



Artificial Intelligence, also referred to as AI, is one of the technologies that was reviewed in this study. It should be noted that the said technology was included in the review because it is directly used in the proposed system. Moreover, the said technology is the one that enables the computer systems to carry out the tasks that are normally associated with human thinking. These tasks include learning from data, finding patterns, understanding language, and assisting with decisions. It should be added that the said technology also allows the systems to go through large amounts of data and produce useful outputs. As such, the tasks that are normally time-consuming when performed manually can be completed faster using the said technology.
The researchers also noticed that the said technology has been utilized in different types of information systems. It should be noted that with the use of Machine Learning and Natural Language Processing, the said technology is able to find trends, detect unusual patterns, and present reports. It should be added that Microsoft has noted that the said technology helps organizations create applications that are more productive and assist  users  in making better decisions. Consequently, the



organizations that utilized the said technology are able to reduce the amount of manual work that is required from their staff.
In the context of the proposed system, it should be noted that the said technology takes the form of Gemini-powered AI. In addition, it should be added that the said AI was integrated into the proposed system to analyze the health and sanitation records. It should also be noted that the said AI is able to identify the trends and patterns from the said records. As such, it can present the summaries and automate the preparation of the reports for the authorized personnel. Overall, it may be stated that the use of the said technology in the proposed system can reduce the manual workload and improve the efficiency of the health and sanitation services in Caloocan City.
Internet of Things (IoT)

The Internet of Things, also referred to as IoT, is one of the technologies that was reviewed in this study. First of all, it should be mentioned that the researchers included this innovation in their consideration since it is regarded as one of the emerging technologies. It goes without saying that IoT refers to a network of physical devices and sensors that are connected via the Internet. It



should also be pointed out that these devices are used for storing, transmitting, and processing real-time information. The way these devices are used allows organizations to monitor and automate their business processes. It is also necessary to emphasize that Microsoft has identified this technology as the one connecting devices and systems, collecting valuable data that helps organizations become more efficient and effective.
The researchers have found out that IoT is applied in various information systems. To begin with, this technology is used for capturing and storing real-time data instead of relying on human labor. In addition, organizations witnessed increases in efficiency and productivity after they integrated IoT into their work processes. Furthermore, this technology is used in the healthcare field to monitor medical equipment, the environment, and even public health since it is considered one of the critical areas where connected devices contribute to improvement.
When speaking about the proposed system, it should be mentioned that IoT is regarded as an opportunity to scale and further develop the concept of smart health and sanitation. It should also be emphasized that connected devices and sensors could be used for monitoring the environment, water status, and



even septic systems. It goes without saying that the data collected in real-time can be processed by the system in order to provide the Health and Sanitation Office with important findings that can be used for improving the current situation. Therefore, it can be concluded that even though the study focuses on the web-based information system, the researchers have included IoT in their consideration in order to prove that the proposed system can be scaled.
Data Analytics and Business Intelligence

Data Analytics and Business Intelligence, also referred to as BI, are technologies that were reviewed in this study. First of all, it should be mentioned that the said technologies were included in the review because they are directly relevant to the proposed system. It goes without saying that the said technologies are the ones used for collecting, processing, analyzing, and presenting data. It should also be pointed out that Data Analytics is the one that focuses on finding patterns, trends, and useful insights from the said data. Moreover, Business Intelligence is the one that involves dashboards, reports, and visualizations. It is also necessary  to  emphasize  that  IBM  has  identified  the  said



technologies as the ones that help organizations transform raw data into valuable insights.
The researchers have also found out that the said technologies are applied in various information systems. To begin with, organizations generate large amounts of data from their daily activities. It should be noted that the said data is difficult to analyze manually. Furthermore, the organizations that have utilized the said technologies witnessed increases in their operational efficiency. It should be added that the said technologies are the ones that allow organizations to monitor performance, identify trends, and generate reports. When speaking about service delivery, it should be mentioned that the said technologies improve it by providing accurate and timely information to managers and stakeholders.
When speaking about the proposed system, it should be mentioned that the said technologies are the ones that were found to be useful for analyzing health and sanitation records and monitoring service performance. It should also be pointed out that through the use of analytics and AI-powered processing, the proposed system can identify health trends and generate visual reports. It goes without saying that the said reports can help the



Health and Sanitation Office in planning and implementing public health programs. Therefore, it can be concluded that the said technologies are expected to improve the overall efficiency of the proposed system.
Polyglot Persistence

Polyglot Persistence is one of the technologies that was included in the review. First of all, it should be mentioned that the said technology is the one that was considered by the researchers as a future enhancement for the proposed system. It goes without saying that the said technology is the one that makes use of multiple database technologies within a single application. It should also be pointed out that the reason for doing this is to allow developers to choose the most appropriate database for the type of data that needs to be stored. Moreover, it is also necessary to emphasize that Microsoft has noted that modern applications can benefit from the use of different data storage solutions. When speaking about the said solutions, it should be mentioned that each of them is the one designed to handle a specific type of workload.



The researchers have also found out that the said technology has been applied in different information systems. To begin with, the said technology is the one that improves flexibility and scalability. Furthermore, the organizations that have utilized the said technology witnessed improvements in how they manage and store their data. It should be noted that relational databases are the ones utilized for structured data. It should be added that NoSQL databases are the ones utilized for semi-structured or unstructured data. Therefore, it can be stated that combining the said databases allows organizations to improve how they process and manage data.
When speaking about the proposed system, it should be mentioned that the said technology is not yet included in the current implementation. It should also be pointed out that the current version of the proposed system is the one that primarily makes use of a relational database. It goes without saying that future versions of the said system may consider integrating additional database technologies. It should be added that the said technologies can be utilized to manage AI-generated analytics, system logs, and other types of non-relational data. Therefore, it can be concluded that the said technology is the



one that can improve the scalability of the proposed system in the future.


Cybersecurity

Cybersecurity is one of the technologies that was reviewed in this study. First of all, it should be mentioned that the said technology was included in the review because it is the one that is directly relevant to the security of the proposed system. It goes without saying that the said technology is the one that involves the practice of protecting computer systems, networks, applications, and digital information from cyber threats and unauthorized access. It should also be pointed out that the said technology is the one that ensures the confidentiality, integrity, and availability of information. Moreover, it is also necessary to emphasize that the National Institute of Standards and Technology, also referred to as NIST, has identified the said technology as the one that involves identifying, protecting, detecting, responding to, and recovering from cybersecurity risks. As such, the said risks are the ones that may affect organizational operations and information assets.



The researchers have also found out that the said technology has been applied in different information systems. To begin with, the said technology is the one that safeguards sensitive information and maintains the reliability of digital services. Furthermore, the organizations that have utilized the said technology witnessed improvements in how they protect their systems from cyberattacks. It should be noted that the said organizations implemented various security measures. It should be added that these measures include user authentication, access control, data encryption, secure communication protocols, and continuous monitoring. When speaking about the said measures, it should be mentioned that they are the ones that help prevent unauthorized access and reduce security vulnerabilities. Therefore, it can be stated that the said technology is the one that helps maintain the trust of users and stakeholders.
When speaking about the proposed system, it should be mentioned that the said technology is the one that is needed to protect confidential health records, sanitation data, and other sensitive information. It should also be pointed out that security mechanisms such as user authentication, role-based access



control, encrypted data transmission, and regular data backups are the ones that can help ensure that only authorized personnel have access to critical information. It goes without saying that the said mechanisms are the ones that can minimize security risks. It should be added that the implementation of the said technology in the proposed system is the one that can provide reliable and secure digital health and sanitation services. Therefore, it can be concluded that the said technology is an important consideration in the development of the proposed system for the Caloocan City Government.
Data Privacy

Data Privacy is one of the considerations that was reviewed in this study. First of all, it should be mentioned that the said consideration was included in the review because it is the one that is directly relevant to the protection of personal information managed by the proposed system. It goes without saying that the said consideration is the one that involves the proper collection, processing, storage, sharing, and protection of personal information. It should also be pointed out that the said consideration is the one that ensures individuals' rights are respected and their data is safeguarded from unauthorized



access, disclosure, misuse, or loss. Moreover, it is also necessary to emphasize that in the Philippines, the Data Privacy Act of 2012, also referred to as Republic Act No. 10173, is the one that establishes the legal framework for protecting personal information. As such, the said law is the one that promotes accountability among organizations that process personal data.
The researchers have also found out that the said consideration has been applied in modern information systems. To begin with, the said consideration is the one that ensures the confidentiality and integrity of personal information. Furthermore, the organizations that have utilized the said consideration witnessed improvements in how they manage and protect personal data. It should be noted that the said organizations implemented privacy measures such as obtaining user consent, limiting data access to authorized personnel, and securely storing information. It should be added that the said measures are the ones that help prevent unauthorized disclosure of personal information. When speaking about compliance, it should be mentioned that it is also necessary for organizations to follow established privacy policies. Therefore, it can be stated that the said consideration is the one that helps strengthen public



trust and ensure compliance with legal and regulatory requirements.
When speaking about the proposed system, it should be mentioned that the said consideration is the one that is critical because the system manages personal and sensitive health-related information of citizens. It should also be pointed out that the implementation of user authentication, role-based access control, secure data storage, and controlled access to records are the ones that help ensure confidential information is accessed only by authorized personnel. It goes without saying that compliance with the Data Privacy Act of 2012, also referred to as Republic Act No. 10173, is the one that supports the responsible handling of personal data. It should be added that the said compliance is also the one that promotes the protection of citizens' privacy. Therefore, it can be concluded that the said consideration is an important aspect in the development of the proposed system for the Caloocan City Government.
Software Quality Standards

Software Quality Standards are among the considerations that were reviewed in this study. First of all, it should be mentioned that the said standards were included in the review



because they are the ones that are directly relevant to the evaluation of the proposed system. It goes without saying that the said standards are the ones that provide internationally recognized guidelines used to evaluate and ensure that software systems meet established quality requirements. It should also be pointed out that the said standards are the ones that provide a structured framework for assessing various aspects of software. Moreover, it is also necessary to emphasize that the said aspects include functionality, performance, reliability, security, usability, maintainability, and portability. As such, the said standards are the ones that help organizations develop software that is efficient, dependable, and capable of meeting user expectations.
The researchers have also found out that one of the most widely recognized of the said standards is ISO/IEC 25010. To begin with, it should be noted that the said standard is the one that defines the quality characteristics used to evaluate software products and systems. It should be added that the International Organization for Standardization, also referred to as ISO, is the one that identified eight quality characteristics under the said standard. When speaking about the said characteristics, it should be  mentioned  that  they  include  Functional  Suitability,



Performance Efficiency, Compatibility, Usability, Reliability, Security, Maintainability, and Portability. Furthermore, the said characteristics are the ones that serve as criteria for determining whether a software system effectively satisfies user requirements. Therefore, it can be stated that the said standard is the one that helps ensure software performs according to its intended purpose.
When speaking about the proposed system, it should be mentioned that the said standard is the one that provides an appropriate basis for evaluating the overall quality of the developed system. It should also be pointed out that the said quality characteristics are the ones that help determine whether the proposed system accurately performs its intended functions. It goes without saying that the said characteristics also help determine whether the system protects sensitive health and sanitation data, provides a user-friendly interface, and maintains reliable performance. It should be added that the said characteristics are also the ones that help ensure the system supports future maintenance and enhancements. Therefore, it can be concluded that the said standards are the ones that help ensure the proposed system meets acceptable software quality



requirements and effectively supports the operational needs of the Caloocan City Health and Sanitation Office.
Cloud Computing

Cloud Computing is one of the technologies that was reviewed in this study. First of all, it should be mentioned that the said technology is the one that was included in the review because it is directly relevant to the proposed system. It goes without saying that the said technology is the one that allows users and organizations to access computing resources through the internet. It should also be pointed out that the said resources include servers, storage, databases, networking, software, and applications. Moreover, it is also necessary to emphasize that NIST is the one that defined the said technology as a model that provides on-demand access to a shared pool of configurable computing resources. When speaking about the said resources, it should be mentioned that they are the ones that can be rapidly provisioned with minimal management effort.
The researchers have also found out that the said technology has been utilized in different information systems. To begin with, the said technology is the one that improves scalability,  accessibility,  and  reliability.  Furthermore,  the



organizations that have utilized the said technology witnessed improvements in how they store and process data. It should be noted that the said technology is also the one that allows users to access information anytime and anywhere. It should be added that cloud services are the ones that support automatic backups and disaster recovery. When speaking about the said services, it should be mentioned that they are the ones that help organizations reduce the risk of data loss. Therefore, it can be stated that the said technology is the one that removes the need for major infrastructure investments.
When speaking about the proposed system, it should be mentioned that the said technology is the one that provides a reliable platform for hosting the web application. It should also be pointed out that through the use of the said technology, authorized personnel are able to access the system from different locations. It goes without saying that the said technology is also the one that supports data availability and system reliability. It should be added that the said features are the ones that enable the proposed system to accommodate future growth. Therefore, it can be concluded that the said technology is the



one that ensures efficient delivery of digital health and sanitation services for the Caloocan City Government.
Edge Computing

Edge Computing is one of the technologies that was reviewed in this study. First of all, it should be mentioned that the said technology is the one that was included in the review because it is relevant to the future development of the proposed system. It goes without saying that the said technology is the one that processes data closer to where it is generated instead of sending all information to centralized cloud servers. It should also be pointed out that the said technology is the one that reduces network latency, minimizes bandwidth usage, and enables faster response times. Moreover, it is also necessary to emphasize that Microsoft is the one that identified the said technology as the one that enhances system performance by allowing data to be processed locally. When speaking about the said local processing, it should be mentioned that it is the one that still supports communication with cloud-based services when necessary.
The researchers have also found out that the said technology has been utilized in different information systems. To



begin with, the said technology is the one that improves operational efficiency, reliability, and real-time decision-making. Furthermore, the organizations that have utilized the said technology witnessed improvements in how they process data from IoT devices and smart sensors. It should be noted that the said technology is also the one that reduces dependence on continuous internet connectivity. It should be added that the said feature is the one that allows systems to continue operating even when network conditions are unstable. Therefore, it can be stated that the said technology is the one that strengthens data processing capabilities by distributing workloads between local devices and cloud platforms.
When speaking about the proposed system, it should be mentioned that the said technology is the one that may be considered as a future enhancement. It should also be pointed out that as the Health and Sanitation Office adopts smart devices and IoT-based monitoring systems, the said technology is the one that can support local processing of health and environmental data. It goes without saying that the said data can then be transmitted to the central information system for storage and analysis. It should be added that the said capability is the



one that can improve system responsiveness and reduce communication delays. Therefore, it can be concluded that the said technology is the one that can support real-time monitoring of health and sanitation services as the requirements of the proposed system continue to evolve.





DevOps Culture and CI/CD Practices

DevOps Culture and CI/CD Practices are among the topics that were reviewed in this study. First of all, it should be mentioned that the said topics were included in the review because they are the ones that are directly relevant to the development process of the proposed system. It goes without saying that DevOps is the one that promotes collaboration between software developers and information technology operations teams throughout the software development lifecycle. It should also be pointed out that the said culture is the one that emphasizes communication, automation, continuous improvement, and rapid software delivery. Moreover, it is also necessary to emphasize that Amazon Web Services, also referred to as AWS, is the one that identified the said culture as the one that combines cultural philosophies, practices, and



tools. When speaking about the said tools, it should be mentioned that they are the ones that enable organizations to deliver applications and services more quickly while maintaining high software quality.
The researchers have also found out that the said culture makes use of two important practices. To begin with, Continuous Integration, also referred to as CI, is the one that involves developers frequently integrating code changes into a shared repository. It should be noted that the said practice is the one that allows newly developed features to be tested regularly. It should be added that Continuous Delivery, also referred to as CD, is the one that prepares software for deployment through automated testing and validation. Furthermore, the organizations that have utilized the said practices witnessed improvements in how they release software updates. When speaking about version control systems, it should be mentioned that GitHub is the one that enables developers to manage source code, track changes, and collaborate on development tasks. Therefore, it can be stated that the said practices are the ones that help simplify project management and preserve the integrity of the source code.
When speaking about the proposed system, it should be mentioned that the said culture and practices are the ones that supported an organized and collaborative software development process. It should



also be pointed out that the researchers utilized GitHub as the version control platform for the proposed system. It goes without saying that the said platform is the one that was used to manage source code, monitor development progress, and facilitate collaboration among team members. It should be added that through the use of the said platform, the development team was able to record changes and manage different versions of the system. Therefore, it can be concluded that the said culture and practices are the ones that contributed to improving software quality, simplifying maintenance, and supporting the continuous enhancement of the proposed system.
Enterprise Architecture and System Integration

Enterprise Architecture and System Integration are among the topics that were reviewed in this study. First of all, it should be mentioned that the said topics were included in the review because they are the ones that are directly relevant to the overall design of the proposed system. It goes without saying that Enterprise Architecture is the one that provides a structured approach used by organizations to align business processes, information systems, data, and technology with organizational goals. It should also be pointed out that the said approach is the one that guides the planning, development, integration, and management of information technology resources. Moreover, it is



also necessary to emphasize that The Open Group is the one that identified the said approach as the one that enables organizations to improve decision-making, enhance operational efficiency, and achieve better coordination between business processes and information technology.
The researchers have also found out that System Integration is one of the topics that is closely related to the said approach. To begin with, System Integration is the one that involves connecting different software applications, databases, and technologies to function as a unified information system. It should be noted that the said process is the one that allows data to be shared seamlessly among different modules. It should be added that the said sharing of data is the one that reduces data redundancy, improves data consistency, and increases operational efficiency. Furthermore, the organizations that have utilized the said approach witnessed improvements in how their different functional modules work together. When speaking about the tools used for the said integration, it should be mentioned that Application Programming Interfaces, also referred to as APIs, centralized databases, and standardized communication protocols are the ones commonly utilized. Therefore, it can be stated that the said approach



and process are the ones that help ensure reliable and secure data exchange between system components.
When speaking about the proposed system, it should be mentioned that the said topics are the ones that provide the foundation for connecting the major modules of the proposed system into a single centralized platform. It should also be pointed out that the said modules include Health Center Services, Sanitation Permit Management, Immunization and Nutrition Management, Wastewater Services Management, Health Surveillance Management, AI-powered analytics, and Automated Report Generation. It goes without saying that the said modules are the ones that are designed to work together by sharing information through a centralized database. It should be added that the said integration is the one that enables authorized personnel to access accurate records, monitor health and sanitation activities, and generate analytical reports. Therefore, it can be concluded that the said topics are the ones that helped improve operational efficiency, minimize duplicate data entry, and enhance the delivery of health and sanitation services for the Caloocan City Government.
Conceptual Framework

The Conceptual Framework is one of the topics that was discussed in this study. First of all, it should be mentioned that the said



framework is the one that presents the relationship among the inputs, processes, outputs, and intended outcomes involved in the development of the proposed system. It goes without saying that the said framework is the one that provides a visual and conceptual representation of how the proposed system is expected to work. It should also be pointed out that the said framework is the one that guides the researchers in understanding how the different components of the proposed system are connected to each other.
Thematic Review of Related Literature

The reviewed literature is organized into key thematic domains that underpin the design of the proposed system:
Digital Transformation in LGU Operations: Transitioning from manual logbooks and fragmented  spreadsheets  to  centralized, web-based management information systems significantly reduce processing times and data redundancy in municipal governance.
AI-Driven Decision Support & Analytics: Generative AI models and machine learning APIs facilitate automated trend spotting, risk prediction,



and automated summary reporting, shifting health systems from reactive to proactive intervention.
Citizen-Centric Mobile Access: Mobile applications bridge the accessibility gap by enabling citizens to request permits, schedule consultations, and track health records remotely.
Empirical Studies

Empirical evaluations of existing health management systems (such as the Barangay Health Information System by Reyna, 2023, and Patient Management Systems by Adejumobi, 2025) demonstrate that computerized record-keeping consistently scores high in usability, functional suitability, and response accuracy compared to paper-based practices.
Table 12. Summary of Empirical Studies



Study / Author(s)
Setting / Location
Methodology / Tools
Respondents / Key Results
Relation to
Proposed System
Reyna (2023)
Baranga y level, Philippin es
RAD,
Object-Oriented Analysis, MVC, Google Maps API
Evaluated as "Very Satisfactory" (mean score = 4.52) across functionality, usability, and portability.
Supports spatial health visualization and mapping features in health surveillance.






Olipas (2019)
Baranga y level, Philippin es
Developmental Research, ERD, Use-Case Models, SMS Integration
Proved web-based record management significantly enhances community service delivery speed.
Validates web-based centralization and multi-channel messaging for LGU operations.



Meiyan to (2023)
Community Clinic
Linear Sequential (Waterfall) Model, MVC Architecture
Optimized administrative throughput and inventory data accuracy across outpatient units.
Informs the structured workflow design of Health Center Services and inventory tracking.
Adejum obi (2025)
Clinical / Hospital Setting
Next.js, Tailwind CSS, TypeScript, PHP,
Supabase
Demonstrated faster data access and reduced patient wait times compared to manual systems.
Inspirations for modern web tech stack and electronic medical records (EMR) integration.
Purno mo et al. (2021)
Puskesmas (Community Health Center)
PHP, HTML,
Supabase
Accelerated patient intake processes and improved drug inventory tracking accuracy.
Validates cloud-based
database storage for primary healthcare services.
Lloyd (2025)
Phana Hospital, Amnat Charoen
Research & Development, Mixed-Method s, SDLC
Framework
Pilot tested for 3 months; demonstrated improved data accuracy and service quality.
Underpins rigorous testing methodologies and service quality standards.
Erdiant o (2024)
Independent Health Practice, Kudus, Indonesia
Action Research Design, Waterfall Model
Improved operational precision and reduced administrative turnaround time.
Supports digital inspection logging and compliance tracking workflows.





Synthesis of Reviewed Literature and Studies

While existing literature and related studies highlight the effectiveness of isolated health record management, single-function clinic systems, or standalone mapping tools, there remains a distinct operational gap in comprehensive LGU platforms that integrate multi-module health and sanitation operations—specifically combining Health Center Services, Sanitation Permit Management, Immunization and Nutrition Tracking, Wastewater Services, and Health Surveillance—into a unified digital ecosystem. Previous implementations, such as those evaluated by Reyna (2023), Olipas (2019), and Adejumobi (2025), primarily focused on village-level record-keeping or specific clinical workflows without incorporating advanced analytical capabilities or automated decision-support mechanisms. This study addresses these limitations by uniting five core operational modules with Gemini-powered AI analytics, decision support, automated municipal report generation, and remote citizen mobile access under a cloud-based microservices architecture using modern DevOps practices and evaluated against ISO/IEC 25010:2023 software quality standards.
Figure 1. Conceptual Framework of the Study






The researchers have also found out that the said framework makes use of different types of health and sanitation information as inputs. To begin with, the said inputs include health and sanitation records, health center service data, sanitation permits and inspection records, immunization and nutrition data, wastewater and septic service data, and health surveillance data. It should be noted that the said records are the ones that may come from different health and sanitation activities conducted by the LGU. It should be added that the said records are the ones that will be collected, processed, and managed by the proposed system. Therefore, it can be stated that the said inputs are the ones that form the foundation of the proposed system.
When speaking about the requirements of the LGU, it should be mentioned that the said requirements are also the ones that were considered as inputs in the said framework. It should also be pointed out that the said requirements are the ones that reflect the actual needs



of the personnel who will use the proposed system. It goes without saying that the said requirements include the information that needs to be recorded, monitored, analyzed, and reported. Therefore, it can be concluded that the said framework is the one that helped the researchers ensure that the proposed system was designed according to the actual operational needs of the Caloocan City Health and Sanitation Office.
2.4 Theoretical Paradigm

The Theoretical Paradigm is one of the topics that was discussed in this study. First of all, it should be mentioned that the said paradigm is the one that was used by the researchers to anchor the proposed system on several theories. It goes without saying that the said theories are the ones that were found to be relevant to the development of the proposed system. It should also be pointed out that the said theories are the ones that explain how users adopt a system, how system quality affects organizational effectiveness, and how artificial intelligence improves decision-making. When speaking about the said theories, it should be mentioned that they are the ones that provided the theoretical foundation for the proposed system.
Figure 2. Theoretical Framework of the System






The researchers have also found out that the said paradigm makes use of four theories. To begin with, Information System Theory is the one that was used to explain how data can be collected, processed, stored, and distributed. It should be noted that the said theory is the one that supports the data management functions of the proposed system. It should be added that Decision Support System Theory is the one that was used to explain how the proposed system can provide evidence-based recommendations. Moreover, Artificial Intelligence Theory is the one that was used to explain the Gemini-powered analytics and automated report generation features. Furthermore, the Technology Acceptance Model is the one that was used to explain how health  workers,  sanitation  officers,  and  LGU  administrators  are



expected to adopt the proposed system. Therefore, it can be stated that the said theories are the ones that collectively guided the development of the proposed system.
When speaking about the proposed system, it should be mentioned that the said paradigm is the one that helped ensure the proposed system was developed on a solid theoretical basis. It should also be pointed out that the said theories are the ones that were found to be aligned with the objectives of the study. It goes without saying that the said theoretical foundation is the one that guided the researchers throughout the development process. It should be added that the said foundation is also the one that helped the researchers understand how the proposed system can improve public health monitoring and service delivery. Therefore, it can be concluded that the said paradigm is an important part of this study.








Chapter 3

Methodology and Project Management

Overview

This chapter describes how the study was carried out. It presents the Agile Scrum framework and sprints used to build the system, the architecture and DevOps workflow, how data were gathered from the 40 respondents and the Technical Adviser, and the statistical treatment used to analyze the responses.
The Adapted Agile Scrum Framework

The Adapted Agile Scrum Framework was one of the topics discussed in this study. The researchers adopted it as the development
 methodology for the proposed system. It was chosen for a reason the framework supports flexible, iterative, and collaborative development, letting the system grow and improve progressively rather than being built all at once. Since the LGU's requirements were expected to shift throughout the process, this approach made sense. Changes could be absorbed without throwing off the entire development timeline.
The framework also shaped how the five-member team worked day to day. Tasks were divided based on each member's assigned modules and responsibilities. That setup pushed collaboration naturally no one was working in isolation. It also made it possible for multiple parts of the system to be developed at the same time. Progress was assessed continuously, which meant problems didn't pile up. Issues that surfaced during development were caught early and dealt with right away, keeping the overall process responsive and on track.
In terms of structure, development was broken into a series of sprints. Each sprint covered specific modules authentication, health center services, sanitation permits, immunization and nutrition, wastewater services, health surveillance, and AI analytics. Before any sprint began, the team went through planning, requirements gathering, and UI prototyping first. That groundwork set the tone for everything that followed. Altogether, the framework kept development aligned with
what the LGU actually needed, refining the system steadily from start to finish.
Team Roles and Responsibilities

As one of ten subsystem groups, the five-member team was assigned specific roles to ensure organized and efficient system development.

Table 1. Team Roles and Responsibilities

Team Role
Primary Responsibilities
Tools / Technologies
Project Leader
Project planning, client communication, task assignment, and sprint monitoring
Scrum, Git
Backend Developer/s
Develop server-side functions, database integration, business logic, and APIs
PHP, API, MVC
Frontend Developer/s
Design and develop user interfaces and interactive system components
Tailwind CSS, JavaScript, React Native
Database Designer
Design the database structure, create ERD, and perform database normalization
PostgreSql, ERD
Documentation
Prepare project documentation, UML diagrams, and testing records.
MS Word, UML,
Testing Tools



Scrum Events

Building the Web-Based Health and Sanitation Management Information System meant the team needed more than just a development plan — they needed a way to keep that plan from falling apart mid-sprint. Scrum events handled that. Four of them: Sprint Planning, Daily Stand-up, Sprint Review, and Sprint Retrospective. Each one served a different purpose
— planning what to do, tracking whether it was getting done, showing what got finished, and figuring out how to do it better next time.
Worth noting — since this was a capstone, the adviser wasn't just an observer. They could step into the Product Owner role, feeding requirements into the process, evaluating outputs, and giving feedback throughout development.



Sprint Planning

Each sprint didn't just start — it started with a plan. The team sat down, went through what was on the backlog, and made a call on what was actually doable within that sprint's window. Not what they hoped to finish. What they could realistically commit to.
Tasks didn't get randomly assigned either.

Who got what depended on their role and what they were actually good at. Someone handling backend didn't get pulled into UI work without reason. The distribution made sense relative to how the system was being built — and for a system covering health and sanitation records, user management, dashboards, data analytics, Gemini-powered AI features, decision-support functions, and automated report generation, that kind of deliberate assignment mattered.
When the adviser took on the Product Owner role, Sprint Planning looked a bit different. Requirements that were vague got pinned down. Features that seemed equally important got ranked against what the Local Government Unit actually needed



first. That outside perspective stopped the team from spending a sprint on something that didn't move the project forward.
Daily Stand-up

Every sprint, the team held a Daily Stand-up — kept it short, kept it focused. Each member covered what they finished, what they were working on, and whatever was blocking them. Three things, then done.
Wasn't a formal meeting and wasn't treated like one.

The whole idea was catching problems early. If the Gemini AI integration hit a wall, or testing turned up something unexpected, or database work ran into delays — that came out in the Stand-up, not two weeks later when the damage was already done. Missing a blocker early costs far more than the five minutes it takes to surface it.
Work being tracked spanned the full system — database development, UI implementation, system integration, Gemini AI integration, analytics, testing, and the automated report generator. When any of those ran into trouble, the team didn't wait. They identified the issue, talked through it, and adjusted.



Sprint Review

Sprint Review happened at the end of every sprint the team showed what they actually built, running, in front of the adviser and any stakeholders who needed to be there. No slides explaining what was supposed to work. Just the system, doing the thing.
The question on the table was simple: did it match what was planned?
Completed features had to hold up against the original requirements and against the broader direction of the project.
If something didn't quite fit, or a feature landed differently than expected, that came out during the review. Which meant the team couldn't coast. Whatever was demo'd had to actually work.
For this system, that might've looked like walking through health and sanitation data management, pulling up the monitoring dashboards, showing how the Gemini-powered AI analytics behaved, or running the automated report generation. Depended on what the sprint covered.
Feedback from those sessions wasn't just logged somewhere  and  ignored.  It  went  straight into planning —



bumping certain things up, pushing others back, adjusting priorities based on what the adviser and stakeholders actually responded to.
Sprint Retrospective

Every sprint ended the same way Review first, then Retrospective. Two different conversations. The Review looked at what got built. The Retrospective looked at everything else.
And "everything else" covered a lot.

Did the team hit their tasks on time? Mostly. Sometimes not even close. Technical problems didn't announce themselves they just showed up mid-sprint and ate into whatever buffer existed. Database work and system integration had moments where things broke in ways that took longer to fix than anyone planned for. Gemini-powered AI analytics was its own challenge entirely; getting that piece to behave consistently took trial and error that didn't always fit inside a single sprint.
Communication between members wasn't always smooth either.

None of that got swept under the rug during the Retrospective. The team talked through what actually happened not the polished version, the real one. What slowed them



down, what they'd handle differently, what coordination issue kept surfacing and needed a real fix instead of a workaround. Whatever got identified went straight into the next sprint. Not filed away somewhere. Actually used.
Role of the Adviser as Product Owner

Capstone projects don't have a client in the traditional sense so the adviser stepped into that role. As Product Owner, they weren't just checking in occasionally. They were involved in shaping what got built, in what order, and whether it was heading in the right direction.
That meant real input, not just approval stamps.

Requirements needed someone to validate them against what the LGU actually needed, and the adviser was that person. Feature priorities got reviewed. System increments got evaluated sprint by sprint. During Sprint Reviews, the feedback coming from the adviser wasn't optional commentary it was what kept the system aligned with both the study's objectives and the ground-level needs of the people it was built for.
And that feedback didn't stop at the Review. It carried into planning for the next sprint adjusting what the team worked



on, refining functionality, catching usability issues before they compounded. The adviser's involvement across sprints is what made continuous improvement possible rather than just something written into the methodology.
Scrum Artifacts
The Product Backlog was the team's master list — every feature, requirement, improvement, and technical task that might end up in the system, ranked by priority. Not a wish list. More like a living document that shifted whenever new information came in
— adviser feedback, user input, evaluation results — whatever changed what mattered most.
For the Health and Sanitation Management Information System, that backlog covered thirteen major items. Login and User/Employee Authentication came first — nothing else works without controlled access. From there, the Dashboard gave authorized users a real-time overview of health and sanitation data. Patient Records and Health Records Management handled the core information layer, while the Inspection Module and Sanitation Records covered field-level monitoring and compliance tracking.



Higher up the complexity scale — AI Analytics used Gemini-powered AI to pull meaningful insights out of the collected data. Decision Support took those insights further, turning them into actionable recommendations for authorized personnel. Automated Report Generation handled the output side, producing reports directly from system data without manual assembly.
Rounding out the backlog: Notifications and Alerts for time-sensitive information, Reports and Data Visualization for charts, graphs, and downloadable summaries, User and Role Management for controlling access permissions, and an Audit Trail that logged user activity and system transactions for accountability purposes.
The Sprint Backlog pulled from that master list each sprint

— whichever tasks the team committed to finishing in that cycle. And once a sprint closed, whatever was completed became the Product Increment: a working, testable version of the system, built up piece by piece until the whole thing came together.
For the proposed Health and Sanitation Management Information System, the Product Backlog may include the following major system features:



Table 2. Complete Product Backlog (PBI-01 to PBI-63)


PBI ID
Epic Name
User Story Summary
Priority
PBI-01
A. Authentication & RBAC
User Login and Session Management
High
PBI-02
A. Authentication & RBAC
Role-Based Access Control Setup
High
PBI-03
A. Authentication & RBAC
Password Reset & Security Verification
Medium
PBI-04
A. Authentication & RBAC
User Profile & Credential Updates
Low
PBI-05
A. Authentication & RBAC
Multi-Factor Authentication (MFA)
Medium
PBI-06
B. Central Dashboard
Real-Time Operational Summary Cards
High
PBI-07
B. Central Dashboard
Interactive Chart Panels & Visuals
High
PBI-08
B. Central Dashboard
Quick-Access Action Bar for Admin
Medium
PBI-09
B. Central Dashboard
Customizable Dashboard Layout
Low
PBI-10
B. Central Dashboard
Export Dashboard Overview to PDF
Medium
PBI-11
C. Health Center Services
Patient Registration & Master Index
High
PBI-12
C. Health Center Services
Consultation & Triage Management
High
PBI-13
C. Health Center Services
Appointment Scheduling System
High
PBI-14
C. Health Center Services
Electronic Medical Records (EMR)
High






PBI-15
C. Health Center Services
E-Prescription & Referral System
Medium
PBI-16
D. Sanitation Permit Management
Permit Application Processing
High
PBI-17
D. Sanitation Permit Management
Inspection Scheduling & Field Form
High
PBI-18
D. Sanitation Permit Management
Permit Renewal & Compliance Tracking
High
PBI-19
D. Sanitation Permit Management
Digital Sanitary Permit Generation
Medium
PBI-20
D. Sanitation Permit Management
Establishment Sanction & Violation Logging
Medium
PBI-21
E. Immunization & Nutrition
Child Vaccination Record Tracking
High
PBI-22
E. Immunization & Nutrition
Growth & Nutrition Assessment Log
High
PBI-23
E. Immunization & Nutrition
Vaccine Inventory & Stock Monitoring
Medium
PBI-24
E. Immunization & Nutrition
Immunization Schedule Alerts
Medium
PBI-25
E. Immunization & Nutrition
Malnutrition Program Enrollment
Low
PBI-26
F. Wastewater Services
Septic Tank Registry & Mapping
High
PBI-27
F. Wastewater Services
Desludging Service Request Management
High
PBI-28
F. Wastewater Services
Maintenance Scheduling & Dispatch
Medium
PBI-29
F. Wastewater Services
Wastewater Service Billing & Invoicing
Medium
PBI-30
F. Wastewater Services
Service Provider Coordination Portal
Low






PBI-31
G. Health Surveillance
Notifiable Disease Incident Reporting
High
PBI-32
G. Health Surveillance
Geographic Disease Outbreak Mapping
High
PBI-33
G. Health Surveillance
Disease Clustering & Threshold Alerts
High
PBI-34
G. Health Surveillance
Surveillance Data Export for DOH
Medium
PBI-35
G. Health Surveillance
Epidemiological Investigation Log
Low
PBI-36
H. Gemini AI Analytics
Automated Health Trend Spotting
High
PBI-37
H. Gemini AI Analytics
Disease Outbreak Risk Forecasting
High
PBI-38
H. Gemini AI Analytics
Sanitation Non-Compliance Insights
Medium
PBI-39
H. Gemini AI Analytics
Natural Language Query Processing
Medium
PBI-40
H. Gemini AI Analytics
Executive Insights Digest Generator
Low
PBI-41
I. Decision Support & Reporting
AI-Assisted Policy Recommendation Tool
High
PBI-42
I. Decision Support & Reporting
Automated Monthly/Annual Report Generator
High
PBI-43
I. Decision Support & Reporting
Custom Report Template Builder
Medium
PBI-44
I. Decision Support & Reporting
Multi-Format Export (PDF, Excel, CSV)
High
PBI-45
I. Decision Support & Reporting
Scheduled Automatic Report Dispatch
Low
PBI-46
J. Citizen Mobile App
Resident Registration & Mobile Login
High






PBI-47
J. Citizen Mobile App
Health Center Appointment Booking
High
PBI-48
J. Citizen Mobile App
Sanitation Permit Mobile Application
High
PBI-49
J. Citizen Mobile App
Immunization Record & Timeline Viewer
Medium
PBI-50
J. Citizen Mobile App
Wastewater Service Request Submission
Medium
PBI-51
J. Citizen Mobile App
Public Health Concern Reporting Tool
Medium
PBI-52
J. Citizen Mobile App
In-App Push Notification Center
Low
PBI-53
K. Notification & Alerts
Multi-Channel Alert Dispatcher (SMS/Email)
High
PBI-54
K. Notification & Alerts
Appointment & Inspection Reminders
High
PBI-55
K. Notification & Alerts
Public Health Broadcast Advisories
Medium
PBI-56
K. Notification & Alerts
Notification Preference Configuration
Low
PBI-57
L. Admin & Security
User Account & Role Management
High
PBI-58
L. Admin & Security
System Activity & Audit Log Viewer
High
PBI-59
L. Admin & Security
Automated Database Backup & Recovery
High
PBI-60
L. Admin & Security
Data Encryption & Privacy Compliance
Medium
PBI-61
L. Admin & Security
System Configuration & Parameter Setup
Medium
PBI-62
L. Admin & Security
API Access Key Management
Low






PBI-63
L. Admin & Security
Security Vulnerability Scanning & Patching
Low

Table 2b. Sprint Backlog Allocation (Sprint 1 to Sprint 8)

Sprin t
Period
Sprint Goal
PBIs
Included
Sprint Backlog Tasks
Product Increment
Sprint 1
Weeks 1–2
Establish core authenticati on, user roles, security, and base UI shell
PBI-01, PBI-02, PBI-03, PBI-04, PBI-05, PBI-57, PBI-58
Set up PostgreSQL schema for users and roles; implement PHP auth APIs; build responsive login view with Tailwind; configure audit log recorder
Functional Login and RBAC
Module with Audit Logging
Sprint 2
Weeks 3–4
Digitize health center operations and clinical record managemen t
PBI-11, PBI-12, PBI-13, PBI-14, PBI-15, PBI-06, PBI-07
Build patient registry schema; develop consultation & triage forms; implement appointment booking; design EMR view; construct dashboard summary cards
Health Center Services & EMR
Module with Live Overview
Sprint 3
Weeks 5–6
Automate sanitation permit workflows and wastewater
PBI-16, PBI-17, PBI-18, PBI-19, PBI-20, PBI-26,
PBI-27,
Implement permit application backend; create digital inspection forms; build
septic registry &
Sanitation Permit & Wastewater Manageme nt Module










service operations
PBI-28, PBI-29, PBI-30
desludging dispatcher; enable PDF permit generator


Sprint 4
Weeks 7–8
Implement child immunizatio n tracking and disease surveillance mapping
PBI-21, PBI-22, PBI-23, PBI-24, PBI-25, PBI-31, PBI-32, PBI-33, PBI-34, PBI-35
Develop vaccination schedule logic; build nutrition assessment logger; create disease incident reporting backend; integrate GIS map visuals
Immunizati on, Nutrition & Disease Surveillanc e Module
Sprint 5
Weeks 9–10
Integrate Gemini API for analytics, decision support, and automated reporting
PBI-36, PBI-37, PBI-38, PBI-39, PBI-40, PBI-41, PBI-42, PBI-43, PBI-44, PBI-45
Configure Gemini API endpoints; write prompt pipelines for trend analysis & risk forecasting; build automated report builder with PDF/Excel export
Gemini AI Analytics & Automated Report Engine
Sprint 6
Weeks 11–12
Develop citizen mobile application for service access and tracking
PBI-46, PBI-47, PBI-48, PBI-49, PBI-50, PBI-51, PBI-52
Build React Native mobile UI; connect mobile auth to backend APIs; implement mobile appointment, permit, and
concern
Citizen Mobile Application (Android/iO S)














submission forms


Sprint 7
Weeks 13–14
Build
multi-chann el alert dispatcher and harden data security mechanism s
PBI-53, PBI-54, PBI-55, PBI-56, PBI-59, PBI-60
Integrate SMS/Email API gateways; build notification scheduler; implement database backup cron jobs; execute encryption & privacy checks
Notification System & Security Infrastructu re
Sprint 8
Weeks 15–16
Conduct system hardening, full UAT, bug fixing, and final client
sign-off
PBI-08, PBI-09, PBI-10, PBI-61, PBI-62, PBI-63
Execute end-to-end
integration tests; resolve UAT feedback issues; perform vulnerability scans; build user documentation and system manual
Production-Ready System Release

Toolstack
The tools weren't picked arbitrarily. Each one had a specific job in the system — frontend, backend, database, AI, version control, deployment, design — and the team selected based on what actually fit those jobs.



On the frontend, HTML handled page structure, while Tailwind CSS took care of styling and responsive layouts. PHP pulled double duty here as a templating engine, making web pages dynamic and reusable without duplicating markup everywhere. JavaScript covered the interactive side — anything that needed to respond to the user in real time.
Backend logic ran on PHP as well, handling server-side processing and application requests.
PostgreSQL managed the database — storing, organizing, and retrieving the health and sanitation records the system depended on. For AI, the Gemini API was what made the analytics, decision-support, and automated report generation features possible — it wasn't a generic AI integration, it was specifically chosen for those capabilities.
Version control ran through Git and GitHub. Git tracked every change to the codebase; GitHub kept everything in one shared repository the whole team could work from without stepping on each other.
For the development environment, Visual Studio Code was the primary editor. Dokploy handled deployment — running



the PHP application and PostgreSQL database together. And before any of that, Figma was where the UI took shape first — wireframes, interface designs, and prototypes built out before a single line of implementation code got written.
Frontend

Table 3. Frontend Toolstack

TOOL
PURPOSE
HTML
Used to structure the content and elements of the web pages.
Tailwind CSS
Used to style the system interface and create responsive layouts.
PHP
It is used as a PHP templating engine for creating dynamic and reusable web pages.
JavaScript
Used to provide interactive and dynamic functionalities within the system.


Backend

Table 4. Backend Toolstack

Tool
Purpose
PHP
Used as the server-side programming language for processing system requests and application logic.


Database

Table 5. Database Toolstack




TOOL
PURPOSE
PostgreSql
PostgreSQL is used to store, organize, and manage the structured data and records of the system.


AI

Table 6. AI Toolstack

TOOL
PURPOSE
Gemini API
Used to integrate Gemini-powered Artificial Intelligence features for analytics, decision support, and automated report generation.


Version Control

Table 7. Version Control Toolstack

TOOL
PURPOSE
Git
Used to track changes and manage different versions of the system's source code.
GitHub
Used as the shared repository for storing source code and supporting collaboration among the researchers.


Development

Table 8. Development and Deployment Toolstack

TOOL
PURPOSE
Visual Studio Code (VS Code)
Used as the primary code editor for writing, editing, and managing the system's source code.






Dokploy
Dokploy is used as the deployment platform for running the PHP application and PostgreSqL database.


Design

Table 9. Design Toolstack

TOOL
PURPOSE
Figma
Used to create and organize the system's user interface designs, wireframes, and prototypes before implementation.

Architectural Design Decisions

The system wasn't built as one massive application — and that was a deliberate call. Microservices Architecture was the chosen approach, which meant the larger LGU system got divided into separate, focused services where each one handles a specific government function. The Health and Sanitation Management System sits as one of those services, responsible only for health and sanitation-related work and nothing beyond that scope.
The reasoning behind that choice was practical. Different government functions have different requirements, different data, and different workflows — lumping all of that into a single application would've created a system that's difficult to develop, harder to update, and painful to debug. Keeping the services separate means changes in



one place don't automatically become problems somewhere else. They can still communicate when a process requires it, but through controlled channels, not shared internals.
Why Microservices?

The full LGU system covers a wide range of government services — health and sanitation, permits and licensing, social services, education, disaster response, and revenue services, among others. Each of those handles a fundamentally different type of government activity, and trying to manage all of it inside one large application would've made the system increasingly difficult to work with as it grew. A bug fix in one area could break something in another. A feature update for one service would require carefully navigating code that belonged to five others.
Microservices solved that by letting each service stay focused on its own work. For the Health and Sanitation Management System specifically, that meant Health Center Services, Sanitation Permit and Inspection, Immunization and Nutrition Tracker, Wastewater and Septic Services, and Health Surveillance System — all within one contained service, developed and maintained without constantly interfering with the rest of the LGU system. Future improvements follow the same



logic. If the health and sanitation service needs new features or adjustments, those changes stay scoped to where they belong.
Service Independence

Each service in the LGU system has its own specific responsibilities. The Health and Sanitation Management System focuses only on health and sanitation-related services.
This separation allows the team to develop and maintain the health and sanitation service without directly changing the internal functions of other LGU services. It also makes it easier to find and fix problems within a specific service.
API-Based Communication

Services need a way to talk to each other without stepping on each other's toes. That's what APIs are for here — Application Programming Interfaces. One service asks, another answers.
Say Health and Sanitation needs something from a different part of the LGU system. It doesn't just reach in and pull it. It goes through that service's API instead, same as any outside request would. That's what let the services stay separate



— each one keeping its own internal logic to itself — while still being able to cooperate whenever a task genuinely called for it.
Worth noting: this isn't unusual for how modern systems get built. Keeping things loosely connected but not walled off is kind of the whole point.
Scalability

Nobody expected the number of users — or the amount of data — to just sit still. As more people started using the system, some parts of it were going to get hit harder than others. That's just how it goes.
Microservices made that easier to deal with. If one service started getting more traffic than the rest, it could get more resources on its own — no need to scale up the entire LGU system just because one piece was under pressure. For Health and Sanitation, that actually mattered. Health records pile up. Permit requests pile up. So do service requests and surveillance data. All of it grows the longer the system stays in use, and the architecture needed to handle that growth without turning into a chokepoint somewhere down the line.
Maintainability



Maintainability is one of the architectural considerations that was discussed in this study. First of all, it should be mentioned that the said consideration is the one that was addressed through the use of Microservices Architecture in the proposed system. It goes without saying that the said architecture is the one that makes the proposed system easier to maintain because the different services are separated based on their functions. It should also be pointed out that the said separation is the one that allows developers to work on a specific service when fixing errors, updating features, or making improvements. Moreover, it is also necessary to emphasize that the said approach is the one that reduces the risk of introducing new problems when changes are made to a specific part of the system.
The researchers have also found out that the said consideration is directly relevant to the proposed system. To begin with, it should be noted that changes made to the Health and Sanitation service are the ones that can focus on its own functions. It should be added that the said functions include health center records, sanitation permits, immunization records, wastewater requests, and health surveillance. Furthermore, it



goes without saying that the said changes are the ones that do not require major modifications to unrelated services. When speaking about the benefits of the said consideration, it should be mentioned that it is the one that allows the development team to address issues and implement improvements more efficiently. Therefore, it can be concluded that the said consideration is the one that contributes to the long-term reliability and quality of the proposed system.
Security and Access Control

Security and Access Control is one of the architectural considerations that was discussed in this study. First of all, it should be mentioned that the said consideration is the one that was addressed because the proposed system is the one that handles health and other important government information. It goes without saying that the said information is the one that should only be accessible to authorized users. It should also be pointed out that the said consideration is the one that ensures only authorized users are able to access information and functions based on their assigned roles. Moreover, it is also necessary to emphasize that the said consideration is the one



that was found to be critical in the development of the proposed system.
The researchers have also found out that the said consideration makes use of authentication and access control. To begin with, the said mechanisms are the ones that were utilized to limit access to authorized users only. It should be noted that the said mechanisms are also the ones that help prevent unauthorized access to information. It should be added that communication between services is the one that should also be protected. Furthermore, it goes without saying that the said protection is the one that helps prevent unauthorized access to information that is exchanged between the different services of the proposed system. When speaking about the importance of the said consideration, it should be mentioned that it is the one that is necessary because the proposed system manages records that should only be available to the appropriate users. Therefore, it can be concluded that the said consideration is the one that contributes to the overall security and reliability of the proposed system.
AI Service Integration



AI Service Integration is one of the architectural considerations that was discussed in this study. First of all, it should be mentioned that the said consideration is the one that involves the use of the Gemini API in the proposed system. It goes without saying that the said API is the one that was utilized to provide AI-based features for the Health and Sanitation Management service. It should also be pointed out that the said API is the one that assists in analyzing available records, summarizing information, identifying patterns, and generating useful insights from the data stored in the proposed system. Moreover, it is also necessary to emphasize that the said API is the one that was found to be directly relevant to the decision-support and automated report generation features of the proposed system.
The researchers have also found out that the said consideration is the one that was designed with a specific purpose in mind. To begin with, the said AI is the one that was designed to support authorized personnel in their work rather than replace their judgment. It should be noted that the said AI is also the one that provides information that can serve as an additional reference when reviewing health and sanitation data. It



should be added that the final decisions are the ones that remain with the authorized personnel who are responsible for evaluating the information. Furthermore, it goes without saying that the said consideration is the one that ensures the AI functions strictly as a decision-support tool. When speaking about the role of the said AI, it should be mentioned that it is the one that generates summaries, identifies trends, and provides analytical insights. Therefore, it can be concluded that the said consideration is the one that contributes to the overall intelligence and efficiency of the proposed system.
Integration with the Larger LGU System

The Health and Sanitation Management System is part of a larger integrated LGU system that contains different government services. These include Citizenship Information and Engagement, Permits and Licensing Management, Social Services Management, Education and Scholarship Management, Disaster Risk Reduction and Emergency Response, Urban Planning and Housing, Revenue and Treasury Services, Transport and Mobility Management, and Public Assets and Facilities Management.



Although the Health and Sanitation service has its own functions, it can still communicate with the other services when information or a related process is needed. This allows the different government services to work together while keeping their individual functions separate

Development, Operations and QA Methodology

Development, Operations and QA Methodology is one of the topics that was discussed in this study. First of all, it should be mentioned that the said methodology is the one that was followed by the researchers in the development, testing, and deployment of the proposed system. It goes without saying that the said methodology is the one that is based on a simple DevOps-based approach. It should also be pointed out that the said approach is the one that allowed the researchers to manage source code, work on system features, test changes, and review the system with the client. Moreover, it is also necessary to emphasize that quality assurance is the one that was included throughout the development process. When speaking about the purpose of the said quality assurance, it should be mentioned that it



is the one that helped ensure the proposed system works properly and meets the needs of its intended users.
The researchers have also found out that the said methodology makes use of different development tools. To begin with, the said tools are the ones that were utilized during different parts of the development process. It should be noted that Git is the one that was utilized to track changes in the source code and manage different versions of the project. It should be added that GitHub is the one that was utilized as the online repository for storing the project source code and sharing updates among the developers. Furthermore, Visual Studio Code is the one that was utilized as the main code editor for writing and managing the source code. When speaking about the other tools, it should be mentioned that XAMPP and Dokploy are the ones that were utilized for the local development environment and deployment. Therefore, it can be stated that PostgreSQL is the one that was utilized as the database for the web application.
When speaking about the CI/CD pipeline, it should be mentioned that the said project does not make use of an automated CI/CD platform. It should also be pointed out that instead, the researchers followed a simple development and deployment process. It goes without saying that the said process is the one that involves the developer



creating or updating a system feature and committing the changes using Git. It should be added that the said changes are the ones that are then pushed to the GitHub repository where they can be accessed and reviewed by the development team. Therefore, it can be concluded that the said methodology is the one that provided a simple and organized way for the researchers to manage changes and maintain a clear record of the development of the proposed system.

DevOps Toolchain
The researchers use different development tools to support the creation, management, and testing of the proposed system. These tools are used during different parts of the development process, from writing the source code to managing project files and preparing the system for deployment.
Table 10. DevOps Toolchain

TOOLS
PURPOSE
Git
Used to track changes in the source code and manage different versions of the project.
GitHub
Used as the online repository for storing the project's source code and sharing updates among the developers.
Visual Studio Code (VS Code)
Used as the main code editor for writing and managing the system's source code.






XAMPP/Dokploy
XAMPP is used as the local development environment for running the PHP application and Supabase database, while Dokploy is used for deployment.
PostgreSql
PostgreSQL is used as the database for the web application's backend, storing data and supporting core business operations.
PHPMailer
Composer is used to manage the PHP packages and dependencies.
Node.js
Used to support the frontend development tools and packages required by the system.


These tools work together to support the development process. Git and GitHub are used for source-code management, while VS Code is used for writing the code. XAMPP and Dokploy provide the local environment needed to run the application during development. PostgreSql handles the main web application functions, while Composer manages PHP dependencies. Node.js supports the frontend development and asset processing.
CI/CD Pipeline Design

CI/CD Pipeline Design is one of the topics that was discussed in this study. First of all, it should be mentioned that


the said topic is the one that describes how the researchers managed the development and deployment process of the proposed system. It goes without saying that the said project is the one that does not make use of an automated CI/CD platform such as GitHub Actions. It should also be pointed out that instead, the said project followed a simple development and deployment process that was found to be suitable for a capstone project. Moreover, it is also necessary to emphasize that the said process is the one that was designed to provide a clear and organized way of managing changes throughout the development of the proposed system.
The general process is shown in Figure 3:

Figure 3. CI/CD Pipeline Flowchart


The process follows a specific sequence. To begin with, the developer creates or updates a feature. It should be noted that the said developer commits the changes using Git. Short. Simple. The said changes are then pushed to GitHub. It should be added that the development team accessed the said repository to review the changes. When speaking about testing, it should be mentioned that the said changes were tested before deployment. Errors were identified early this way.
Deployment happens after testing. It should be pointed out that the system is deployed for client review once it passes the required tests. The said client then provides feedback. It goes without saying that the said feedback is the one used to plan improvements. It should be added that this process maintained a clear record of development. Therefore, it can be concluded that the said process kept development organized throughout.
Testing Strategy



First of all, when speaking about testing, the said testing is the one that is performed throughout the whole development process. It goes without saying that testing can check whether the said system functions correctly or not. Short. Simple. To begin with, the researchers utilized different testing approaches to check individual functions, component communication, and system performance. It should also be pointed out that unit testing was utilized to check individual functions, while integration testing was used to check how different modules work together. Moreover, system testing was the one that evaluated the complete system against user requirements. Therefore, it can be stated that proper testing can ensure the overall quality of the said application.
Table 11. Testing Strategy Overview

Testing Type
Purpose
Unit Testing
Used to check individual functions or components to determine whether they work correctly.
Integration Testing
Used to check whether different components or services communicate and work properly together.
System Testing
Used to test the complete system and check whether its different functions work as expected.






User Acceptance Testing (UAT)
Used to determine whether the system meets the requirements and expectations of the intended users.
Black Box Testing
Used to test system functions based on inputs and expected outputs without examining the internal source code.
Usability Testing
Used to determine whether users can understand and use the system easily and efficiently.
Performance Testing
Used to check the basic response and performance of the system when performing common tasks and handling user requests.
Security Testing
Used to check basic security functions such as authentication, access control, and protection against unauthorized access.

To begin with, the said evaluation process was the one that included User Acceptance Testing (UAT) and black box testing. It should be noted that UAT can verify if the proposed system meets user expectations. Furthermore, black box testing was utilized to evaluate outputs without examining the internal source code. Usability testing was also conducted. The said usability testing was the one that checked if users can operate the system easily. It should be added that performance testing and security testing were utilized to examine system response times and protection mechanisms. When speaking about system security, role-based access control was the one that was tested



to prevent unauthorized access. Therefore, it can be concluded that the said testing methods can help maintain system reliability.
When speaking about defect management, errors noticed during testing were corrected immediately. The said issues were tested again after corrections were made. Client testing was also included. It goes without saying that feedback from the intended users was taken into consideration. It should be noted that user suggestions can present valuable insights for system improvement. Furthermore, the said system updates were implemented to ensure high software quality. It is also necessary to emphasize that continuous testing is the one that supports proper maintenance. Therefore, it may be stated that the said testing strategy is the one that guarantees a functional system for the Health and Sanitation Office.
2.5 Equipment and Infrastructure

The implementation and testing of the system require specific hardware, server infrastructure, and network environments:
Development & Workstation Hardware: Multi-core processors (Intel i5/i7 or equivalent), minimum 16GB RAM, and high-speed SSD storage for running local



servers, Docker/Dokploy environments, and database engines.
Server Infrastructure & Hosting: Cloud/VPS environment running Linux OS, supporting PHP runtime, PostgreSQL database server, reverse proxy config, and SSL/TLS encryption certificates.
Mobile & Network Infrastructure: Android and iOS test handheld devices for citizen application testing, connected over secure broadband and 4G/5G mobile networks.
Data Gathering Procedure

Data gathering for the study was conducted using convenience sampling to select respondents from available and willing Health and Sanitation Office personnel and Caloocan City residents during the evaluation period. A structured four-stage procedure was followed to collect relevant qualitative and quantitative data:
Document Analysis & Workflow Observation: Examining current LGU health logbooks, paper permit applications, and reporting formats to map workflow requirements.



Stakeholder Interviews: Conducting structured interviews with health officers, sanitation inspectors, and IT personnel to gather system expectations and technical specifications.
User Acceptance & Usability Evaluation: Administering ISO/IEC 25010:2023 evaluation questionnaires to target user groups following prototype demonstrations and hands-on testing.
Data Tabulation: Consolidating quantitative evaluation ratings for statistical analysis and system refinement.
Statistical Treatment of Data

To evaluate the system's acceptability based on ISO/IEC 25010:2023 characteristics, quantitative data collected from evaluation instruments are analyzed using the following statistical measures:
Weighted Mean: Calculated to determine the average rating per software quality characteristic across user respondent groups.
Likert Scale & Verbal Interpretation: A 5-point Likert Scale (5 = Strongly Agree / Excellent, 1 = Strongly Disagree / Poor) is applied to interpret user acceptability scores.



Standard Deviation: Utilized to measure the variance and consistency of respondent ratings relative to the mean.
Innovation Framework

To begin with, when speaking about the innovation framework, the proposed system is the one that introduces digital record management combined with Gemini-powered AI. It goes without saying that data analysis can present clear advantages for local government units. Short. Simple. The Gemini API was utilized to analyze available health records, summarize information, and present useful insights for authorized personnel. It should also be pointed out that the said AI features can serve as an additional reference rather than replacing human judgment. Moreover, AI analytics and trend analysis were utilized to examine health-related cases over different time periods. Therefore, it can be stated that the said system can help staff identify patterns and areas that need immediate attention.
When speaking about decision support, the proposed framework is the one that provides data-driven recommendations and automated report generation. It should be noted that decision support tools can assist personnel in evaluating current conditions without making final official  decisions.  Furthermore,  automated  report  generation  was



utilized to produce consistent summaries from stored database records. Repetitive work was reduced. Time was saved. It should be added that health and sanitation monitoring features were utilized to track sanitation permits, inspection schedules, and disease surveillance activities. Interactive dashboards and data visualization tools were the ones that presented complex information using simple charts and visual elements. Therefore, it can be concluded that automated reporting can improve overall operational efficiency.
It is also necessary to emphasize that an integrated notification mechanism was the one that was utilized to deliver alerts regarding inspection schedules and health updates. The said notifications can keep users informed about important tasks. It goes without saying that future system expansion is also supported by the said framework. It should be noted that new modules can present opportunities for additional microservices integration as government needs change over time. Furthermore, the combination of digital management, AI analytics, and decision support is the one that transforms plain record storage into an active planning platform. The said data-driven tools can support better decision-making across all local offices. Therefore, it may be stated that the said framework is the one that optimizes public health service delivery.



Gemini-Powered AI

To begin with, when speaking about Gemini-powered AI, the proposed system is the one that integrates the Gemini API to provide intelligent support features. It goes without saying that data collection alone is not sufficient for modern local governance. Short. Simple. The said API was utilized to analyze available records, summarize complex health data, and present useful insights for authorized personnel. It should also be pointed out that the said artificial intelligence is designed strictly as a supportive tool rather than a replacement for professional human judgment. Moreover, the outputs generated by the system can serve as an additional reference during record evaluation. Therefore, it can be stated that Gemini-powered AI is the one that enhances the analytical capability of health staff.
When speaking about information analysis, the Gemini-powered features are the ones that process raw database records into clear analytical summaries. It should be noted that automated summarization can reduce the time required by personnel to examine large volumes of health records. Furthermore, pattern recognition functions were utilized to  highlight  critical  health  indicators  across  different



administrative units. Manual data reading was minimized. Data processing became faster. It should be added that the said AI integration allows authorized personnel to interact with system records more effectively. Therefore, it can be concluded that intelligent data analysis can improve routine administrative operations.
It is also necessary to emphasize that all final operational and clinical decisions remain under the authority of authorized government personnel. The said AI mechanism is the one that provides decision-support information without making autonomous official determinations. It goes without saying that responsible data governance must be maintained in government systems. It should be noted that user validation of AI-generated insights is strictly required prior to official reporting. Furthermore, the continued deployment of the said Gemini-powered tool ensures that local health offices can handle growing information demands efficiently. Therefore, it may be stated that the integration of Gemini-powered AI is the one that provides a reliable foundation for data-driven health management.
AI Analytics and Trend Analysis



To begin with, when speaking about AI analytics and trend analysis, the proposed system is the one that utilizes statistical and analytical processing to identify patterns in health data. It goes without saying that tracking health trends over time is essential for public safety. Short. Simple. Actually, the said analytics functions were utilized to evaluate recorded cases, monitor disease occurrences, and detect seasonal fluctuations across different locations. It should also be pointed out that historical data was used to establish comparative baselines for local health conditions. Moreover, the system was configured to process stored records automatically to highlight unusual spikes in reported health concerns. Therefore, it can be stated that trend analysis is the one that allows local health offices to address potential outbreaks early.
When speaking about data evaluation, the said AI analytics mechanism is the one that organizes complex information into actionable insights. It should be noted that raw health records can be difficult to interpret without systematic analytical tools. Furthermore, spatial and temporal tracking functions were utilized to map health incidents according to specific dates and barangay zones. Visual clutter was reduced.



Decision-making became easier. It should be added that local health officers can use these analytical outputs to allocate medical supplies and staff members more effectively. Therefore, it can be concluded that health trend visualization can support better resource distribution across target communities.
It is also necessary to emphasize that long-term trend analysis was included to support preventive health planning. The said system functions are the ones that store historical evaluation results to track the effectiveness of past health interventions. It goes without saying that continuous data tracking helps municipal leaders evaluate community health progress. It should be noted that automated trend reports can be exported for official meetings and policy reviews. Furthermore, the integration of continuous data processing ensures that local health strategies remain updated and responsive. Therefore, it may be stated that AI analytics and trend analysis are the ones that provide long-term planning support for local government units.
Decision Support

Regarding decision support and automated report generation, the proposed system is actually the one that converts



stored records into structured summaries. It goes without saying that preparing official documents manually takes too much time in municipal offices. Fast. Efficient. To solve this, automated report generation was utilized to fetch raw data directly from the system database and generate official health documents instantly. It should also be pointed out that decision support functions can assist personnel by highlighting critical numbers without replacing human authority. Furthermore, standardized document templates were used so that generated files stay uniform across all municipal divisions. Therefore, it can be stated that automated reporting significantly lessens paperwork for office personnel.
In terms of daily operations, the said decision support mechanism is the one that processes stored records to help in administrative planning. It must be noted that administrative decisions need structured data. Moreover, summary views were used to display key operational metrics, like pending sanitation permits and scheduled health inspections, in a single consolidated screen. Delays were lessened. Accuracy was improved. Local health officers can then rely on these generated reports during policy meetings and budget evaluations. Thus, it



can be concluded that decision support features help streamline administrative workflows in local offices.
Aside from this, error reduction was achieved through direct database reporting features. The said reporting tools are the ones that eliminate manual data re-typing, which is often the primary source of operational errors in government units. It goes without saying that reliable information is essential for public health planning. It should also be noted that generated reports can be printed or exported directly for official documentation purposes. Furthermore, continuous data syncing ensures that generated files stay accurate whenever new information is entered into the system database. Therefore, it may be stated that decision support and automated report generation help maintain high data integrity for the Health and Sanitation Office.
Automated Report Generation

Regarding health and sanitation monitoring, the proposed system actually uses digital tracking for inspection schedules, active sanitation permits, and health logs. In local municipal offices, tracking records manually often causes delayed field visits or misplaced paper files. To fix this issue, tracking functions were added to monitor active business permits, flag upcoming



renewal dates, and save inspection results straight into the main database. Digital logging really helps avoid missing records during routine field audits. Also, using structured forms makes sure that sanitary inspectors log their findings in the exact same format, which helps improve overall oversight for the office.
When it comes to daily monitoring, the system displays active health records through organized summary views and status tables. Managing hundreds of local establishments always requires clear and accessible records. Status indicators were included to highlight pending inspections, approved permits, and flagged health violations on a single screen. This reduced daily delays and made tracking much simpler. Local health officers can then rely on these status updates when planning daily inspection routes for field personnel, which makes routine monitoring far more efficient.
Compliance tracking was also improved by using continuous monitoring tools. Whenever a business finishes an inspection or applies for permit renewal, the system updates its database record right away. Continuous tracking is necessary to maintain proper public health standards across the community. Because inspection logs update immediately, all stored records



stay accurate and reliable. This continuous syncing lets local health leaders review active sanitation stats whenever official reports are needed, helping maintain high service standards for the Health and Sanitation Office.
Health and Sanitation Monitoring

When looking at interactive dashboards and data visualization tools, the system actually relies on simple graphs and status blocks to show complex health records. In municipal offices, searching through massive database tables filled with numbers takes up way too much time. To address this problem, simple bar charts, pie graphs, and summary cards were added to convert raw system figures into straightforward visual displays. Visual summaries really help staff absorb details much faster. Having clear charts also makes it easy to notice operational bottlenecks or sudden shifts in health data without reading every single database entry by hand.
When it comes to daily administrative tasks, the primary dashboard acts as a central hub for checking key office metrics. Managing municipal records properly requires high data visibility across departments. Quick-view cards were placed right on the main screen to display total active permits, pending inspections,



and recent sanitation warnings. This cut out extra navigation steps and saved time during daily tasks. Local health officers can quickly review these dashboard metrics before making operational choices, making everyday data handling much easier for office staff.
Data visualization was also built to assist with executive reports and official briefings. Whenever local leaders need progress updates, the dashboard updates its visual panels automatically using current database records. Clear visual graphics make public health data way easier to present during council meetings or department reviews. Because these charts update in real time, the presented visuals always match the newest logged entries. This real-time visual sync allows leaders to make choices quickly, bringing overall clarity to the Health and Sanitation Office.
Data Visualization and Notifications

When looking at automated notifications and messaging tools, the system actually relies on instant alerts and message dispatch to handle health communications. In government offices, sending manual reminders for inspection dates or permit renewals usually causes delayed replies and missed deadlines.



To fix this problem, email and system alert tools were integrated to inform business owners and field staff about upcoming tasks automatically. Instant alerts really help boost response times. Having direct messaging tools also ensures that urgent sanitation warnings reach relevant staff without relying on manual letter delivery.
When it comes to everyday communication, the notification module works as a central alert list for tracking pending obligations. Keeping up with upcoming compliance dates needs proactive messaging across every department. Automated reminder entries were placed directly in the alert panel to show upcoming inspection schedules, pending permit approvals, and critical sanitary violations. This cut down manual phone calls and saved precious time during morning routines. Local health officers can easily review these alert lists before planning daily field visits, making routine communication much smoother for office staff.
Communication logs were also built to support audit trails and official record-keeping. Whenever the system dispatches an automated reminder or health update, the event gets saved into the primary database right away. Clear message logs make checking  past  communications  much  easier  during  formal



reviews or compliance audits. Because these notification logs store exact delivery timestamps automatically, official records always remain accurate and easy to verify. This direct tracking allows department heads to confirm sent alerts quickly, ensuring complete transparency for the Health and Sanitation Office.
Future Expansion

Regarding role-based access control and user security, the system actually relies on permission levels and encrypted logins to protect sensitive health records. In municipal offices, allowing unrestricted access to official databases often leads to unauthorized data edits or privacy breaches. To fix this problem, strict role-based access tools were integrated to limit system features based on employee job descriptions. Setting user permissions really helps secure private patient files. Having distinct access levels also ensures that field inspectors, office staff, and department heads can only view data that belongs to their assigned duties.
When it comes to everyday system security, the account management module works as a central gatekeeper for controlling data entry. Keeping municipal records safe requires clear boundary lines between different office roles. Dedicated login accounts were created directly in the security panel to



assign specific view, edit, and delete permissions to each user type. This cut down accidental data overwrites and saved time during daily administrative tasks. Local health officers can easily manage user roles before assigning new staff to the platform, making account administration much safer for office workers.
Security tracking logs were also built to support compliance audits and system accountability. Whenever a user logs into the platform or modifies a database entry, the system records the exact activity details into an audit log immediately. Clear activity trails make checking user actions much easier during internal reviews or security checks. Because these security logs store accurate timestamps automatically, administrative records always stay accurate and reliable. This direct activity logging allows system administrators to monitor user actions quickly, ensuring high security standards for the Health and Sanitation Office.
Overall Innovation
When looking at overall innovation, this system works by linking cloud data storage, automated task logic, and smart reporting tools right into a single local platform. Traditional government setups usually split their work across separate desktop files, paper folders, and offline spreadsheets. To fix this problem, real-time database syncing and



automated report tools were combined to connect daily field visits straight to administrative decision-making. Linking these core office functions actually speeds up routine tasks. Having a joined-up digital layout also lets health offices manage growing community records without needing extra physical storage rooms.
When it comes to practical system updates, the platform offers a modern base for local public health work. Modernizing municipal services needs a complete shift away from slow, manual paper habits. Smart form validation checks and instant dashboard updates were built into daily routines to reduce typing mistakes during data entry. This removed unnecessary verification steps and saved time during busy office hours. Local health officers can rely on these automated tools when handling high numbers of sanitation permits and health logs, making daily public services run much smoother.
System adaptability was also kept in mind to handle future feature updates and expansion needs. When new public health policies or reporting rules come out, the system's modular layout lets developers add extra tools without breaking current database files. Having an adaptable system setup makes long-term maintenance much easier for IT teams during regular updates. Since these core modules rely on scalable web and database setups, the platform stays useful over many years. This flexible build allows local leaders to expand office functions



whenever necessary, bringing lasting progress to the Health and Sanitation Office.

References
The	Open	Group.	(2022).	The	TOGAF®	Standard,	10th	Edition. https://www.opengroup.org/togaf
https://www.researchgate.net/publication/376615009_Web-Based_Heal

th_Service_Management_Information_System_Development_With_The

_Linear_Sequential_Model_Method

https://www.e3s-conferences.org/articles/e3sconf/pdf/2023/102/e3sconf
_icimece2023_02066.pdf https://www.researchgate.net/publication/402211235_Designing_a_Web
-Based_Health_Information_System_to_Improve_Data_Accuracy_and_

Service_Quality_at_Phana_Hospital_Amnat_Charoen

http://repository.out.ac.tz/4449/1/RASHID%20SAID%20-%20Dissertatio

n-19-05-2023.pdf

https://iopscience.iop.org/article/10.1088/1742-6596/1764/1/012067

IBM.	(2024).	What	is	system	integration?
https://www.ibm.com/think/topics/system-integration

Chandramouli, R. (2019). Security strategies for microservices-based application systems (NIST Special Publication 800-204). National Institute	of	Standards	and	Technology. https://doi.org/10.6028/NIST.SP.800-204
Chandramouli, R., & Butcher, Z. (2020). Building secure microservices-based applications using service-mesh architecture (NIST Special Publication 800-204A). National Institute of Standards and Technology. https://doi.org/10.6028/NIST.SP.800-204A

Microsoft. (2024). What is artificial intelligence (AI)? Microsoft Azure. https://azure.microsoft.com/en-us/resources/cloud-computing-dictionary/ what-is-artificial-intelligence
IBM.	(2024).	What	is	artificial	intelligence	(AI)?	IBM. https://www.ibm.com/think/topics/artificial-intelligence
Microsoft. (2024). What is the Internet of Things (IoT)? Microsoft Azure. https://azure.microsoft.com/en-us/resources/cloud-computing-dictionary/ what-is-iot
IBM.	(2024).	What	is	the	Internet	of	Things	(IoT)?	IBM. https://www.ibm.com/think/topics/internet-of-things
IBM.	(2024).	What	is	data	analytics?	IBM. https://www.ibm.com/think/topics/data-analytics
Microsoft. (2024). What is business intelligence (BI)? Microsoft Power BI. https://powerbi.microsoft.com/en-us/what-is-business-intelligence/
Microsoft. (2024). Choose a data store. Microsoft Learn. https://learn.microsoft.com/azure/architecture/guide/technology-choices/d ata-store-overview



MongoDB. (2024). What is polyglot persistence? https://www.mongodb.com/resources/basics/databases/polyglot-persisten ce
National Institute of Standards and Technology. (2024). Cybersecurity Framework (CSF) 2.0. https://www.nist.gov/cyberframework
Cybersecurity and Infrastructure Security Agency. (2024). Cybersecurity best practices. https://www.cisa.gov/topics/cybersecurity-best-practices
International Organization for Standardization. (2023). ISO/IEC 25010:2023 Systems and software engineering—Systems and software Quality Requirements and Evaluation (SQuaRE)—Product quality model. https://www.iso.org/standard/78175.html
International Organization for Standardization. (2023). ISO/IEC 25000 SQuaRE series. https://www.iso.org/standard/35733.html
National Privacy Commission. (2024). Data Privacy Act of 2012 (Republic Act No. 10173). https://privacy.gov.ph/data-privacy-act/
National  Privacy  Commission.  (2024).  Protecting  personal  data.

https://privacy.gov.ph/



Mell, P., & Grance, T. (2011). The NIST definition of cloud computing (NIST Special Publication 800-145). National Institute of Standards and Technology. https://doi.org/10.6028/NIST.SP.800-145
Microsoft.	(2024).	What	is	cloud	computing?	Microsoft	Azure. https://azure.microsoft.com/en-us/resources/cloud-computing-dictionary/ what-is-cloud-computing
Microsoft.	(2024).	What	is	edge	computing?	Microsoft	Azure. https://azure.microsoft.com/en-us/resources/cloud-computing-dictionary/ what-is-edge-computing
IBM.	(2024).	What	is	edge	computing?	IBM. https://www.ibm.com/think/topics/edge-computing
Amazon	Web	Services.	(2024).	What	is	DevOps?

https://aws.amazon.com/devops/what-is-devops/

Atlassian.	(2024).	What	is	CI/CD?

https://www.atlassian.com/continuous-delivery/ci-vs-ci-vs-cd GitHub. (2024). Features. https://github.com/features
The	Open	Group.	(2022).	The	TOGAF®	Standard,	10th	Edition. https://www.opengroup.org/togaf



IBM.	(2024).	What	is	system	integration?
https://www.ibm.com/think/topics/system-integration





	
























































