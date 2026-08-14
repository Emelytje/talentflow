import type {
  Database,
  Candidate,
  Vacancy,
  Client,
  Appointment,
  Task,
  Email,
  Activity,
  Source,
  Stage,
} from "./types";

const COLORS = [
  "#234a34",
  "#8b5e3c",
  "#3a6647",
  "#b3793f",
  "#2c5238",
  "#754d31",
  "#568063",
  "#c49463",
];

function iso(daysFromNow: number, hour = 9, minute = 0): string {
  const d = new Date();
  d.setDate(d.getDate() + daysFromNow);
  d.setHours(hour, minute, 0, 0);
  return d.toISOString();
}

function dateOnly(daysFromNow: number): string {
  const d = new Date();
  d.setDate(d.getDate() + daysFromNow);
  return d.toISOString().slice(0, 10);
}

let counter = 0;
const id = (p: string) => `${p}_${(++counter).toString(36)}${Date.now().toString(36).slice(-3)}`;

export function createSeed(): Database {
  counter = 0;

  const clients: Client[] = [
    {
      id: "cl_techvision",
      name: "TechVision BV",
      contactName: "Sofie Vermeersch",
      contactEmail: "sofie@techvision.be",
      contactPhone: "+32 478 12 34 56",
      industry: "IT & Software",
      location: "Antwerpen",
      status: "Actief",
      openJobs: 3,
      avatarColor: COLORS[0],
      since: "2023-04-12",
    },
    {
      id: "cl_greentech",
      name: "GreenTech Solutions",
      contactName: "Bram De Coninck",
      contactEmail: "bram@greentech.be",
      contactPhone: "+32 471 98 76 54",
      industry: "Duurzame energie",
      location: "Gent",
      status: "Actief",
      openJobs: 2,
      avatarColor: COLORS[2],
      since: "2023-09-01",
    },
    {
      id: "cl_innovateco",
      name: "InnovateCo",
      contactName: "Lise Peeters",
      contactEmail: "lise@innovateco.be",
      contactPhone: "+32 495 55 44 33",
      industry: "Consultancy",
      location: "Brussel",
      status: "Actief",
      openJobs: 1,
      avatarColor: COLORS[1],
      since: "2024-01-20",
    },
    {
      id: "cl_fintrust",
      name: "FinTrust Group",
      contactName: "Karel Janssens",
      contactEmail: "karel@fintrust.be",
      contactPhone: "+32 468 22 11 00",
      industry: "Finance",
      location: "Antwerpen",
      status: "Prospect",
      openJobs: 0,
      avatarColor: COLORS[4],
      since: "2024-06-15",
    },
    {
      id: "cl_medcare",
      name: "MedCare Plus",
      contactName: "Nadia El Amrani",
      contactEmail: "nadia@medcareplus.be",
      contactPhone: "+32 489 33 22 11",
      industry: "Gezondheidszorg",
      location: "Leuven",
      status: "Actief",
      openJobs: 1,
      avatarColor: COLORS[3],
      since: "2023-11-08",
    },
  ];

  const vacancies: Vacancy[] = [
    {
      id: "vac_java",
      title: "Java Developer",
      client: "TechVision BV",
      clientId: "cl_techvision",
      location: "Antwerpen",
      status: "Actief",
      employmentType: "Voltijds",
      salaryRange: "€4.000 - €5.200",
      description:
        "Voor een groeiend softwareteam zoeken we een ervaren Java Developer die complexe backend-systemen mee uitbouwt. Je werkt in een agile omgeving met moderne tooling.",
      requirements: [
        "5+ jaar ervaring met Java & Spring Boot",
        "Kennis van microservices en REST API's",
        "Ervaring met SQL en PostgreSQL",
        "CI/CD en Docker",
        "Goede kennis Nederlands en Engels",
      ],
      openings: 2,
      createdAt: iso(-21),
    },
    {
      id: "vac_marketing",
      title: "Marketing Specialist",
      client: "GreenTech Solutions",
      clientId: "cl_greentech",
      location: "Mechelen",
      status: "Actief",
      employmentType: "Voltijds",
      salaryRange: "€3.200 - €4.000",
      description:
        "Als Marketing Specialist geef je vorm aan de online strategie van een duurzame scale-up. Je combineert content, campagnes en data-analyse.",
      requirements: [
        "3+ jaar ervaring in digitale marketing",
        "Kennis van SEO/SEA en Google Analytics",
        "Sterke copywriting skills",
        "Ervaring met marketing automation",
      ],
      openings: 1,
      createdAt: iso(-18),
    },
    {
      id: "vac_pm",
      title: "Project Manager",
      client: "InnovateCo",
      clientId: "cl_innovateco",
      location: "Brussel",
      status: "Actief",
      employmentType: "Voltijds",
      salaryRange: "€4.500 - €5.800",
      description:
        "Ervaren Project Manager gezocht om digitale transformatieprojecten te leiden bij internationale klanten.",
      requirements: [
        "PMP of Prince2 certificaat",
        "5+ jaar projectmanagement ervaring",
        "Sterke stakeholdermanagement skills",
        "Vloeiend Nederlands, Frans en Engels",
      ],
      openings: 1,
      createdAt: iso(-15),
    },
    {
      id: "vac_hr",
      title: "HR Officer",
      client: "MedCare Plus",
      clientId: "cl_medcare",
      location: "Leuven",
      status: "Actief",
      employmentType: "4/5",
      salaryRange: "€2.900 - €3.600",
      description:
        "Voor een zorgorganisatie zoeken we een HR Officer die het volledige personeelsbeleid mee ondersteunt.",
      requirements: [
        "Bachelor HR of gelijkwaardig door ervaring",
        "Kennis van sociale wetgeving",
        "Ervaring met payroll",
        "Empathisch en discreet",
      ],
      openings: 1,
      createdAt: iso(-12),
    },
    {
      id: "vac_account",
      title: "Account Manager",
      client: "TechVision BV",
      clientId: "cl_techvision",
      location: "Gent",
      status: "Actief",
      employmentType: "Voltijds",
      salaryRange: "€3.500 - €4.500 + commissie",
      description:
        "Commercieel talent gezocht om nieuwe klanten binnen te halen en bestaande accounts te laten groeien.",
      requirements: [
        "Bewezen B2B sales ervaring",
        "Resultaatgericht en zelfstandig",
        "Sterke onderhandelingsvaardigheden",
      ],
      openings: 1,
      createdAt: iso(-9),
    },
    {
      id: "vac_ux",
      title: "UX/UI Designer",
      client: "TechVision BV",
      clientId: "cl_techvision",
      location: "Antwerpen",
      status: "Actief",
      employmentType: "Voltijds",
      salaryRange: "€3.400 - €4.400",
      description:
        "Creatieve UX/UI Designer die gebruiksvriendelijke interfaces ontwerpt voor B2B software producten.",
      requirements: [
        "Portfolio met UX/UI werk",
        "Ervaring met Figma",
        "Kennis van design systems",
        "Oog voor detail",
      ],
      openings: 1,
      createdAt: iso(-7),
    },
    {
      id: "vac_devops",
      title: "DevOps Engineer",
      client: "GreenTech Solutions",
      clientId: "cl_greentech",
      location: "Gent",
      status: "On hold",
      employmentType: "Voltijds",
      salaryRange: "€4.200 - €5.500",
      description:
        "DevOps Engineer om de cloudinfrastructuur uit te bouwen en te automatiseren.",
      requirements: [
        "Ervaring met AWS of Azure",
        "Kubernetes & Terraform",
        "CI/CD pipelines",
      ],
      openings: 1,
      createdAt: iso(-30),
    },
  ];

  function mkCandidate(
    name: string,
    role: string,
    stage: Stage,
    source: Source,
    vacancyId: string | null,
    skills: string[],
    experienceYears: number,
    appliedDays: number,
    rating: number,
    cvExtra = ""
  ): Candidate {
    const [first, ...rest] = name.split(" ");
    const last = rest.join(" ");
    const email = `${first.toLowerCase()}.${last.toLowerCase().replace(/\s/g, "")}@email.be`;
    return {
      id: id("cand"),
      name,
      role,
      stage,
      source,
      email,
      phone: `+32 4${Math.floor(60 + Math.random() * 39)} ${Math.floor(
        10 + Math.random() * 89
      )} ${Math.floor(10 + Math.random() * 89)} ${Math.floor(10 + Math.random() * 89)}`,
      location: ["Antwerpen", "Gent", "Brussel", "Mechelen", "Leuven", "Hasselt"][
        Math.floor(Math.random() * 6)
      ],
      vacancyId,
      skills,
      experienceYears,
      cv: `${name} — ${role}\n\nProfiel: ${experienceYears} jaar ervaring als ${role}. Sterk in ${skills
        .slice(0, 3)
        .join(", ")}. ${cvExtra}\n\nVaardigheden: ${skills.join(
        ", "
      )}.\n\nTalen: Nederlands (moedertaal), Engels (vloeiend).`,
      aiScore: null,
      aiSummary: null,
      appliedAt: iso(-appliedDays, 8 + (counter % 8), (counter * 7) % 60),
      avatarColor: COLORS[counter % COLORS.length],
      rating,
    };
  }

  const candidates: Candidate[] = [
    // Applied
    mkCandidate("Laura Peeters", "Marketing Specialist", "applied", "Website", "vac_marketing", ["SEO", "Content marketing", "Google Ads", "Copywriting"], 4, 0, 4, "Werkte eerder bij een marketingbureau."),
    mkCandidate("Tom Janssens", "Java Developer", "applied", "LinkedIn", "vac_java", ["Java", "Spring Boot", "PostgreSQL", "Docker"], 6, 0, 5, "Bouwde schaalbare betalingsplatformen."),
    mkCandidate("Sara De Vries", "HR Officer", "applied", "Indeed", "vac_hr", ["Payroll", "Sociale wetgeving", "Recruitment"], 3, 1, 3),
    mkCandidate("Yasmine Bouazza", "UX/UI Designer", "applied", "Website", "vac_ux", ["Figma", "Design systems", "Prototyping"], 5, 1, 4),
    mkCandidate("Pieter Maes", "Account Manager", "applied", "Referral", "vac_account", ["B2B sales", "Onderhandelen", "CRM"], 7, 2, 4),

    // Screening
    mkCandidate("Jeroen Maes", "Finance Controller", "screening", "LinkedIn", null, ["Financiële analyse", "Excel", "SAP"], 8, 3, 4, "Zoekt uitdaging in controlling."),
    mkCandidate("Nina Vermeulen", "Project Manager", "screening", "Website", "vac_pm", ["Prince2", "Stakeholdermanagement", "Agile"], 6, 3, 5),
    mkCandidate("David Mertens", "Account Manager", "screening", "Indeed", "vac_account", ["Sales", "Klantrelaties", "Prospectie"], 5, 4, 3),
    mkCandidate("Ilse Claes", "Marketing Specialist", "screening", "LinkedIn", "vac_marketing", ["Social media", "Analytics", "Branding"], 4, 5, 4),

    // Interview
    mkCandidate("Kevin Van Damme", "Business Analyst", "interview", "Website", null, ["Requirements analyse", "SQL", "Power BI"], 5, 6, 5, "Sterke analytische skills."),
    mkCandidate("Lisa Willems", "UX/UI Designer", "interview", "Referral", "vac_ux", ["Figma", "User research", "Wireframing"], 6, 7, 5, "Portfolio met award-winning designs."),
    mkCandidate("Thomas Geens", "System Engineer", "interview", "LinkedIn", "vac_devops", ["Linux", "AWS", "Kubernetes"], 7, 8, 4),
    mkCandidate("Anke Dubois", "Java Developer", "interview", "LinkedIn", "vac_java", ["Java", "Spring Boot", "Microservices", "Kafka"], 8, 9, 5),

    // Offer
    mkCandidate("Sofie Claes", "HR Manager", "offer", "Website", "vac_hr", ["HR strategie", "Coaching", "Payroll"], 9, 12, 5),
    mkCandidate("Michael D'Hondt", "DevOps Engineer", "offer", "LinkedIn", "vac_devops", ["Terraform", "Azure", "CI/CD"], 7, 14, 4),
    mkCandidate("Emma Jacobs", "Recruiter", "offer", "Referral", null, ["Sourcing", "Interviewing", "Employer branding"], 5, 15, 4),

    // Hired
    mkCandidate("Robin Segers", "Java Developer", "hired", "LinkedIn", "vac_java", ["Java", "Spring", "SQL"], 6, 25, 5),
    mkCandidate("Fatima Ouali", "Marketing Specialist", "hired", "Website", "vac_marketing", ["SEO", "Content", "Email marketing"], 5, 30, 5),

    // Rejected
    mkCandidate("Bart Wouters", "Account Manager", "rejected", "Indeed", "vac_account", ["Sales"], 2, 20, 2),
  ];

  const appointments: Appointment[] = [
    {
      id: id("appt"),
      title: "Interview – Lisa Willems",
      type: "Interview",
      date: dateOnly(0),
      time: "09:00",
      durationMin: 60,
      withPerson: "Lisa Willems",
      withRole: "UX/UI Designer",
      clientName: "TechVision BV",
      location: "Kantoor Antwerpen",
      notes: "Tweede gesprek, focus op portfolio.",
    },
    {
      id: id("appt"),
      title: "Kennismaking – Jeroen Maes",
      type: "Kennismaking",
      date: dateOnly(0),
      time: "10:30",
      durationMin: 45,
      withPerson: "Jeroen Maes",
      withRole: "Finance Controller",
      clientName: "GreenTech Solutions",
      location: "Online (Teams)",
      notes: "Eerste kennismaking.",
    },
    {
      id: id("appt"),
      title: "Interview – Sara De Vries",
      type: "Interview",
      date: dateOnly(0),
      time: "13:00",
      durationMin: 60,
      withPerson: "Sara De Vries",
      withRole: "HR Officer",
      clientName: "InnovateCo",
      location: "Kantoor Brussel",
      notes: "",
    },
    {
      id: id("appt"),
      title: "Evaluatie – Tom Janssens",
      type: "Evaluatie",
      date: dateOnly(0),
      time: "15:00",
      durationMin: 30,
      withPerson: "Tom Janssens",
      withRole: "Java Developer",
      clientName: "TechVision BV",
      location: "Online (Teams)",
      notes: "Technische evaluatie bespreken.",
    },
    {
      id: id("appt"),
      title: "Interview – Kevin Van Damme",
      type: "Interview",
      date: dateOnly(1),
      time: "10:00",
      durationMin: 60,
      withPerson: "Kevin Van Damme",
      withRole: "Business Analyst",
      clientName: "InnovateCo",
      location: "Kantoor Brussel",
      notes: "",
    },
    {
      id: id("appt"),
      title: "Intake – FinTrust Group",
      type: "Intake",
      date: dateOnly(2),
      time: "14:00",
      durationMin: 90,
      withPerson: "Karel Janssens",
      withRole: "HR Director",
      clientName: "FinTrust Group",
      location: "Kantoor Antwerpen",
      notes: "Nieuwe vacatures bespreken.",
    },
    {
      id: id("appt"),
      title: "Belafspraak – Nina Vermeulen",
      type: "Bel",
      date: dateOnly(3),
      time: "11:15",
      durationMin: 20,
      withPerson: "Nina Vermeulen",
      withRole: "Project Manager",
      clientName: "InnovateCo",
      location: "Telefonisch",
      notes: "",
    },
  ];

  const tasks: Task[] = [
    { id: id("task"), title: "Screening afronden van Tom Janssens", done: false, dueDate: dateOnly(0), priority: "Hoog", relatedTo: "Tom Janssens" },
    { id: id("task"), title: "Feedback vragen aan TechVision over Lisa Willems", done: false, dueDate: dateOnly(0), priority: "Hoog", relatedTo: "TechVision BV" },
    { id: id("task"), title: "Contract opstellen voor Sofie Claes", done: false, dueDate: dateOnly(1), priority: "Hoog", relatedTo: "Sofie Claes" },
    { id: id("task"), title: "Referenties nabellen Michael D'Hondt", done: false, dueDate: dateOnly(1), priority: "Middel", relatedTo: "Michael D'Hondt" },
    { id: id("task"), title: "Vacaturetekst DevOps herwerken", done: false, dueDate: dateOnly(2), priority: "Middel", relatedTo: "GreenTech Solutions" },
    { id: id("task"), title: "LinkedIn campagne opzetten Marketing Specialist", done: false, dueDate: dateOnly(3), priority: "Laag", relatedTo: "GreenTech Solutions" },
    { id: id("task"), title: "Kandidatenlijst voorbereiden voor InnovateCo", done: true, dueDate: dateOnly(-1), priority: "Middel", relatedTo: "InnovateCo" },
    { id: id("task"), title: "Onboarding plannen Robin Segers", done: true, dueDate: dateOnly(-2), priority: "Hoog", relatedTo: "Robin Segers" },
    { id: id("task"), title: "Maandrapport recruitment afwerken", done: false, dueDate: dateOnly(4), priority: "Laag", relatedTo: "Intern" },
    { id: id("task"), title: "Nieuwe kandidaten screenen (5)", done: false, dueDate: dateOnly(0), priority: "Middel", relatedTo: "Algemeen" },
    { id: id("task"), title: "Offerte versturen naar FinTrust Group", done: false, dueDate: dateOnly(2), priority: "Hoog", relatedTo: "FinTrust Group" },
    { id: id("task"), title: "Evaluatiegesprek voorbereiden Tom Janssens", done: true, dueDate: dateOnly(-1), priority: "Middel", relatedTo: "Tom Janssens" },
  ];

  const emails: Email[] = [
    {
      id: id("mail"),
      from: "Laura Peeters",
      fromEmail: "laura.peeters@email.be",
      subject: "Sollicitatie Marketing Specialist",
      preview: "Beste, graag stel ik mij kandidaat voor de functie van Marketing Specialist...",
      body:
        "Beste Emely,\n\nGraag stel ik mij kandidaat voor de functie van Marketing Specialist bij GreenTech Solutions. In bijlage vindt u mijn CV en motivatiebrief.\n\nIk heb 4 jaar ervaring in digitale marketing en ben sterk gemotiveerd om bij te dragen aan een duurzame organisatie.\n\nMet vriendelijke groet,\nLaura Peeters",
      date: iso(0, 8, 45),
      read: false,
      folder: "inbox",
      avatarColor: COLORS[0],
    },
    {
      id: id("mail"),
      from: "Sofie Vermeersch",
      fromEmail: "sofie@techvision.be",
      subject: "Re: Kandidaten Java Developer",
      preview: "Bedankt voor de profielen. Tom Janssens ziet er sterk uit, kunnen we...",
      body:
        "Dag Emely,\n\nBedankt voor de doorgestuurde profielen. Tom Janssens ziet er heel sterk uit. Kunnen we een technische evaluatie inplannen deze week?\n\nGroeten,\nSofie",
      date: iso(0, 9, 20),
      read: false,
      folder: "inbox",
      avatarColor: COLORS[1],
    },
    {
      id: id("mail"),
      from: "Kevin Van Damme",
      fromEmail: "kevin.vandamme@email.be",
      subject: "Bevestiging interview",
      preview: "Bedankt voor de uitnodiging, ik bevestig graag het gesprek van morgen...",
      body:
        "Beste,\n\nBedankt voor de uitnodiging. Ik bevestig graag het gesprek van morgen om 10u00 op kantoor Brussel.\n\nTot dan!\nKevin",
      date: iso(-1, 16, 10),
      read: true,
      folder: "inbox",
      avatarColor: COLORS[2],
    },
    {
      id: id("mail"),
      from: "Bram De Coninck",
      fromEmail: "bram@greentech.be",
      subject: "Nieuwe vacature DevOps",
      preview: "We willen graag de DevOps vacature terug activeren, hebben jullie...",
      body:
        "Hoi Emely,\n\nWe willen graag de DevOps Engineer vacature terug activeren. Hebben jullie nog geschikte kandidaten in de pipeline?\n\nAlvast bedankt,\nBram",
      date: iso(-1, 11, 30),
      read: true,
      folder: "inbox",
      avatarColor: COLORS[3],
    },
    {
      id: id("mail"),
      from: "Nadia El Amrani",
      fromEmail: "nadia@medcareplus.be",
      subject: "HR Officer profielen?",
      preview: "Hallo, kunnen we deze week de eerste profielen voor de HR Officer functie...",
      body:
        "Hallo Emely,\n\nKunnen we deze week de eerste profielen bekijken voor de HR Officer functie? We willen graag snel schakelen.\n\nMet vriendelijke groet,\nNadia",
      date: iso(-2, 14, 5),
      read: true,
      folder: "inbox",
      avatarColor: COLORS[4],
    },
    {
      id: id("mail"),
      from: "Emely Gillabel",
      fromEmail: "emely.gillabel11@gmail.com",
      subject: "Uitnodiging interview – Lisa Willems",
      preview: "Beste Lisa, graag nodigen wij je uit voor een tweede gesprek...",
      body:
        "Beste Lisa,\n\nGraag nodigen wij je uit voor een tweede gesprek voor de functie van UX/UI Designer bij TechVision BV, op vrijdag om 09u00.\n\nTot dan!\nEmely",
      date: iso(-1, 10, 0),
      read: true,
      folder: "sent",
      avatarColor: COLORS[5],
    },
  ];

  const activities: Activity[] = [
    { id: id("act"), type: "cv", title: "Nieuw cv ontvangen", subtitle: "Laura Peeters heeft gesolliciteerd op Marketing Specialist", time: "10 min geleden" },
    { id: id("act"), type: "appointment", title: "Afspraak bevestigd", subtitle: "Interview met Kevin Van Damme morgen om 10:00", time: "1 uur geleden" },
    { id: id("act"), type: "task", title: "Taak voltooid", subtitle: "Screening van Tom Janssens voltooid", time: "1 uur geleden" },
    { id: id("act"), type: "client", title: "Nieuwe klant toegevoegd", subtitle: "FinTrust Group toegevoegd als prospect", time: "2 uur geleden" },
    { id: id("act"), type: "email", title: "E-mail ontvangen", subtitle: "Sofie Vermeersch (TechVision) over Java Developer", time: "3 uur geleden" },
    { id: id("act"), type: "cv", title: "Nieuw cv ontvangen", subtitle: "Yasmine Bouazza heeft gesolliciteerd op UX/UI Designer", time: "5 uur geleden" },
  ];

  return { candidates, vacancies, clients, appointments, tasks, emails, activities };
}
