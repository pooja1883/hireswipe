/* Sample data for the employer screens (front-end only, no database) */
const IMG = 'assets/img/';
const CANDIDATES = [
  {id:1,name:'Aarav Mehta',age:27,role:'Full-Stack Developer',exp:'3–5 Years',industry:'Information Technology',salary:'₹12 LPA',location:'Ahmedabad, Gujarat',skills:['PHP','MySQL','React']},
  {id:2,name:'Priya Nair',age:25,role:'UI/UX Designer',exp:'1–3 Years',industry:'Design',salary:'₹8 LPA',location:'Bengaluru, Karnataka',skills:['Figma','Research','Prototyping']},
  {id:3,name:'Rohan Shah',age:24,role:'Data Analyst',exp:'1–3 Years',industry:'Analytics',salary:'₹7 LPA',location:'Pune, Maharashtra',skills:['SQL','Python','Power BI']},
  {id:4,name:'Neha Patel',age:26,role:'Digital Marketer',exp:'3–5 Years',industry:'Marketing',salary:'₹6.5 LPA',location:'Surat, Gujarat',skills:['SEO','Ads','Analytics']},
  {id:5,name:'Kabir Singh',age:29,role:'DevOps Engineer',exp:'5+ Years',industry:'Information Technology',salary:'₹20 LPA',location:'Hyderabad, Telangana',skills:['AWS','Docker','CI/CD']},
  {id:6,name:'Ananya Iyer',age:28,role:'HR Executive',exp:'3–5 Years',industry:'Human Resources',salary:'₹5.5 LPA',location:'Mumbai, Maharashtra',skills:['Hiring','Payroll','Onboarding']},
  {id:7,name:'Vikram Joshi',age:31,role:'Sales Manager',exp:'5+ Years',industry:'Sales',salary:'₹14 LPA',location:'Ahmedabad, Gujarat',skills:['B2B','CRM','Negotiation']},
  {id:8,name:'Sana Khan',age:23,role:'Content Writer',exp:'Fresher',industry:'Media',salary:'₹3.6 LPA',location:'Delhi, NCR',skills:['Copywriting','Editing','SEO']}
].map(c => ({...c, img: IMG + 'p' + c.id + '.svg'}));

const NOTIFS = [
  {id:1,img:IMG+'p1.svg',title:'Aarav Mehta accepted your interest',desc:'He is open to a conversation about the Full-Stack Developer role.',time:'2m ago',fresh:true},
  {id:2,img:IMG+'n-cal.svg',title:'Interview starting soon',desc:'Your interview with Priya Nair begins in 30 minutes.',time:'28m ago',fresh:true},
  {id:3,img:IMG+'n-job.svg',title:'Your job post is live',desc:'Senior Full-Stack Developer is now visible to 1,200+ candidates.',time:'1h ago',fresh:true},
  {id:4,img:IMG+'p5.svg',title:'New match: Kabir Singh',desc:'A DevOps Engineer with 5+ years matches your open position.',time:'3h ago'},
  {id:5,img:IMG+'n-star.svg',title:'Profile viewed 24 times',desc:'Candidates are exploring your company page this week.',time:'Yesterday'},
  {id:6,img:IMG+'p3.svg',title:'Rohan Shah updated his profile',desc:'Added Power BI and two new projects to his portfolio.',time:'Yesterday'},
  {id:7,img:IMG+'n-cal.svg',title:'Interview completed',desc:'Feedback for Neha Patel is pending. Share your notes.',time:'2 days ago'},
  {id:8,img:IMG+'p6.svg',title:'Ananya Iyer is available',desc:'She marked herself as immediately available for hiring.',time:'3 days ago'}
];

const JOBS = [
  {title:'Senior Full-Stack Developer',employment:'Full Time',exp:'3–5 Years',min:12,max:18,location:'Ahmedabad, Gujarat',type:'Permanent',workplace:'Hybrid',posted:'3d ago',applicants:24},
  {title:'UI/UX Designer',employment:'Full Time',exp:'2–4 Years',min:6,max:10,location:'Bengaluru, Karnataka',type:'Permanent',workplace:'Remote',posted:'5d ago',applicants:41},
  {title:'Data Analyst Intern',employment:'Internship',exp:'Fresher',min:2.4,max:3.6,location:'Pune, Maharashtra',type:'Temporary',workplace:'On-site',posted:'1w ago',applicants:88},
  {title:'DevOps Engineer',employment:'Contract',exp:'4–6 Years',min:15,max:22,location:'Hyderabad, Telangana',type:'Temporary',workplace:'Remote',posted:'2w ago',applicants:17}
];

/* offsets are minutes from "now" so Live / Past / Future always have sample data */
const INTERVIEWS = [
  {cand:1,round:'Technical round',mode:'Video call',off:-15,dur:45},
  {cand:2,round:'Design review',mode:'Video call',off:150,dur:45},
  {cand:5,round:'Technical round',mode:'Video call',off:1440+60,dur:60},
  {cand:7,round:'HR round',mode:'In-person',off:2880+120,dur:30},
  {cand:6,round:'Culture fit',mode:'Phone call',off:5760+30,dur:30},
  {cand:4,round:'HR round',mode:'Phone call',off:-240,dur:30,status:'Completed'},
  {cand:3,round:'Technical round',mode:'Video call',off:-1440-60,dur:45,status:'Completed'},
  {cand:8,round:'Screening',mode:'Phone call',off:-4320,dur:20,status:'Cancelled'}
];

/* Home feed: employer job posts and employee ("open to work") posts */
const FEED = [
  {type:'job',company:'TechNova Solutions',color:['#6366f1','#4338ca'],time:'2h',text:'We are growing our engineering team. Come build products used by thousands of people every day.',title:'Backend Developer (Node.js)',location:'Bengaluru, Karnataka',employment:'Full Time',workplace:'Hybrid',salary:'₹10–16 LPA',exp:'2–4 Years',likes:48,comments:6},
  {type:'talent',cand:1,time:'3h',text:'Open to new opportunities in full-stack development. Happy to relocate within Gujarat.',likes:32,comments:4},
  {type:'talent',cand:2,time:'5h',text:'Looking for a product design role where research and craft go hand in hand. Portfolio available on request.',likes:57,comments:9},
  {type:'job',company:'Brightpath Finance',color:['#0ea5e9','#0369a1'],time:'6h',text:'Our analytics team is hiring. If you love turning numbers into decisions, we would like to meet you.',title:'Data Analyst',location:'Pune, Maharashtra',employment:'Full Time',workplace:'On-site',salary:'₹6–9 LPA',exp:'1–3 Years',likes:73,comments:11},
  {type:'talent',cand:5,time:'8h',text:'DevOps engineer with 6 years of cloud experience, available to join within 30 days.',likes:41,comments:5},
  {type:'job',company:'Lumen Studio',color:['#f59e0b','#b45309'],time:'1d',text:'Lumen is hiring a designer to shape our next-generation brand experience. Remote-friendly.',title:'Senior UI/UX Designer',location:'Mumbai, Maharashtra',employment:'Full Time',workplace:'Remote',salary:'₹12–18 LPA',exp:'4–6 Years',likes:96,comments:14},
  {type:'talent',cand:4,time:'1d',text:'Performance marketer who has scaled campaigns from zero to 1M reach. Open to hybrid roles in Gujarat.',likes:28,comments:3},
  {type:'job',company:'GreenLeaf Retail',color:['#10b981','#047857'],time:'2d',text:'Join our growing sales team and help us expand across western India.',title:'Regional Sales Manager',location:'Ahmedabad, Gujarat',employment:'Full Time',workplace:'On-site',salary:'₹9–14 LPA',exp:'5+ Years',likes:35,comments:7}
];

/* ---------- Job seeker (employee) side ---------- */
const COMP = {'TechNova Solutions':['#6366f1','#4338ca'],'Brightpath Finance':['#0ea5e9','#0369a1'],'Lumen Studio':['#f59e0b','#b45309'],'GreenLeaf Retail':['#10b981','#047857'],'Orbit Media':['#8b5cf6','#6d28d9']};
const SEEKER_JOBS = [
  {company:'TechNova Solutions',title:'Backend Developer (Node.js)',employment:'Full Time',exp:'2–4 Years',min:10,max:16,location:'Bengaluru, Karnataka',type:'Permanent',workplace:'Hybrid',posted:'2h ago',applicants:48},
  {company:'Brightpath Finance',title:'Data Analyst',employment:'Full Time',exp:'1–3 Years',min:6,max:9,location:'Pune, Maharashtra',type:'Permanent',workplace:'On-site',posted:'6h ago',applicants:73},
  {company:'Lumen Studio',title:'Senior UI/UX Designer',employment:'Full Time',exp:'4–6 Years',min:12,max:18,location:'Mumbai, Maharashtra',type:'Permanent',workplace:'Remote',posted:'1d ago',applicants:96},
  {company:'GreenLeaf Retail',title:'Regional Sales Manager',employment:'Full Time',exp:'5+ Years',min:9,max:14,location:'Ahmedabad, Gujarat',type:'Permanent',workplace:'On-site',posted:'2d ago',applicants:35},
  {company:'TechNova Solutions',title:'Web Developer Intern',employment:'Internship',exp:'Fresher',min:2.4,max:3.6,location:'Ahmedabad, Gujarat',type:'Temporary',workplace:'Hybrid',posted:'3d ago',applicants:120},
  {company:'Orbit Media',title:'Content Writer',employment:'Contract',exp:'1–2 Years',min:4,max:6,location:'Delhi, NCR',type:'Temporary',workplace:'Remote',posted:'4d ago',applicants:58},
  {company:'Brightpath Finance',title:'Junior Accountant',employment:'Part Time',exp:'Fresher',min:3,max:4.5,location:'Surat, Gujarat',type:'Permanent',workplace:'On-site',posted:'1w ago',applicants:64}
];
const SEEKER_NOTIFS = [
  {id:1,img:IMG+'c1.svg',title:'TechNova Solutions viewed your profile',desc:'A recruiter from TechNova looked at your profile and resume.',time:'5m ago',fresh:true},
  {id:2,img:IMG+'n-cal.svg',title:'Interview starting soon',desc:'Your Data Analyst interview with Brightpath Finance is live now.',time:'12m ago',fresh:true},
  {id:3,img:IMG+'c3.svg',title:'You have been shortlisted',desc:'Lumen Studio shortlisted you for Senior UI/UX Designer.',time:'1h ago',fresh:true},
  {id:4,img:IMG+'n-job.svg',title:'New job match for you',desc:'Backend Developer (Node.js) at TechNova Solutions matches your skills.',time:'3h ago'},
  {id:5,img:IMG+'c4.svg',title:'GreenLeaf Retail sent a message',desc:'Thanks for applying! We would love to schedule a quick call.',time:'Yesterday'},
  {id:6,img:IMG+'n-star.svg',title:'Strengthen your profile',desc:'Add a professional summary to get discovered by more employers.',time:'Yesterday'},
  {id:7,img:IMG+'c2.svg',title:'Interview feedback received',desc:'Brightpath Finance shared feedback on your HR round.',time:'3 days ago'}
];
const SEEKER_INTERVIEWS = [
  {company:'Brightpath Finance',role:'Data Analyst',round:'Technical round',mode:'Video call',who:'Ritu Sharma · Hiring Manager',off:-10,dur:45},
  {company:'TechNova Solutions',role:'Backend Developer',round:'HR round',mode:'Video call',who:'Aman Verma · Talent Partner',off:180,dur:30},
  {company:'Lumen Studio',role:'Senior UI/UX Designer',round:'Portfolio review',mode:'Video call',who:'Kavya Rao · Design Lead',off:1440+90,dur:60},
  {company:'GreenLeaf Retail',role:'Regional Sales Manager',round:'Final round',mode:'In-person',who:'Suresh Patel · Director',off:2880+180,dur:45},
  {company:'Orbit Media',role:'Content Writer',round:'Screening call',mode:'Phone call',who:'Isha Malik · Recruiter',off:5760+60,dur:20},
  {company:'TechNova Solutions',role:'Web Developer Intern',round:'Screening call',mode:'Phone call',who:'Aman Verma · Talent Partner',off:-300,dur:20,status:'Completed'},
  {company:'Lumen Studio',role:'Senior UI/UX Designer',round:'Design task review',mode:'Video call',who:'Kavya Rao · Design Lead',off:-1440-120,dur:45,status:'Selected'},
  {company:'Brightpath Finance',role:'Junior Accountant',round:'HR round',mode:'Phone call',who:'Ritu Sharma · Hiring Manager',off:-4320,dur:30,status:'Not selected'}
];

/* notification categories (used by notification settings) */
const NOTIF_TYPES = {
  employer: {1:'match',2:'interview',3:'job',4:'match',5:'profile',6:'match',7:'interview',8:'match'},
  seeker: {1:'profile',2:'interview',3:'app',4:'job',5:'message',6:'profile',7:'interview'}
};
NOTIFS.forEach(n => n.type = NOTIF_TYPES.employer[n.id]);
SEEKER_NOTIFS.forEach(n => n.type = NOTIF_TYPES.seeker[n.id]);
