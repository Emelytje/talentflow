export type Stage =
  | "applied"
  | "screening"
  | "interview"
  | "offer"
  | "hired"
  | "rejected";

export const STAGES: { key: Stage; label: string }[] = [
  { key: "applied", label: "Applied" },
  { key: "screening", label: "Screening" },
  { key: "interview", label: "Interview" },
  { key: "offer", label: "Offer" },
  { key: "hired", label: "Aangenomen" },
  { key: "rejected", label: "Afgewezen" },
];

export type Source = "Website" | "LinkedIn" | "Indeed" | "Referral" | "Andere";

export interface Candidate {
  id: string;
  name: string;
  role: string;
  stage: Stage;
  source: Source;
  email: string;
  phone: string;
  location: string;
  vacancyId: string | null;
  skills: string[];
  experienceYears: number;
  cv: string;
  aiScore: number | null;
  aiSummary: string | null;
  appliedAt: string; // ISO
  avatarColor: string;
  rating: number; // 0-5
}

export type VacancyStatus = "Actief" | "On hold" | "Gesloten";

export interface Vacancy {
  id: string;
  title: string;
  client: string;
  clientId: string;
  location: string;
  status: VacancyStatus;
  employmentType: string;
  salaryRange: string;
  description: string;
  requirements: string[];
  openings: number;
  createdAt: string;
}

export type ClientStatus = "Actief" | "Prospect" | "Inactief";

export interface Client {
  id: string;
  name: string;
  contactName: string;
  contactEmail: string;
  contactPhone: string;
  industry: string;
  location: string;
  status: ClientStatus;
  openJobs: number;
  avatarColor: string;
  since: string;
}

export type AppointmentType =
  | "Interview"
  | "Kennismaking"
  | "Evaluatie"
  | "Intake"
  | "Bel";

export interface Appointment {
  id: string;
  title: string;
  type: AppointmentType;
  date: string; // ISO date (yyyy-mm-dd)
  time: string; // HH:mm
  durationMin: number;
  withPerson: string;
  withRole: string;
  clientName: string;
  location: string;
  notes: string;
}

export type Priority = "Hoog" | "Middel" | "Laag";

export interface Task {
  id: string;
  title: string;
  done: boolean;
  dueDate: string; // ISO date
  priority: Priority;
  relatedTo: string;
}

export interface Email {
  id: string;
  from: string;
  fromEmail: string;
  subject: string;
  preview: string;
  body: string;
  date: string; // ISO
  read: boolean;
  folder: "inbox" | "sent";
  avatarColor: string;
}

export interface Activity {
  id: string;
  type: "cv" | "appointment" | "task" | "client" | "email";
  title: string;
  subtitle: string;
  time: string;
}

export interface Database {
  candidates: Candidate[];
  vacancies: Vacancy[];
  clients: Client[];
  appointments: Appointment[];
  tasks: Task[];
  emails: Email[];
  activities: Activity[];
}
