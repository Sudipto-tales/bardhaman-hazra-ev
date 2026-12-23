/* Demo data for the admin HTML mockups. All made up. Times are Asia/Kolkata. */
(function () {
  const AV = ["#2f7a4d", "#5b4fb0", "#b4632a", "#2563a8", "#9a3d6b", "#3a7d7a", "#7a6a2a", "#4a5568"];

  // status: moving | stopped | offline | alert | offduty
  const employees = [
    { id: 1,  code: "FE-101", name: "Rahul Sharma",   phone: "98220 11223", area: "Kothrud",       status: "moving",  speed: 24, since: 6,   seen: 0,  battery: 78, gps: true,  app: "1.4.2", km: 42.6, visits: 7, orders: 4, x: 28, y: 56, heading: 40,  check: "09:02", late: false },
    { id: 2,  code: "FE-102", name: "Priya Patil",    phone: "98901 44556", area: "Baner",         status: "stopped", speed: 0,  since: 18,  seen: 1,  battery: 64, gps: true,  app: "1.4.2", km: 31.2, visits: 5, orders: 3, x: 36, y: 22, heading: 0,   check: "09:11", late: false },
    { id: 3,  code: "FE-103", name: "Amit Kulkarni",  phone: "97654 22110", area: "Hadapsar",      status: "alert",   speed: 0,  since: 12,  seen: 3,  battery: 41, gps: false, app: "1.4.1", km: 18.9, visits: 3, orders: 1, x: 78, y: 62, heading: 0,   check: "09:34", late: true, alertText: "GPS off" },
    { id: 4,  code: "FE-104", name: "Sneha Deshmukh", phone: "99223 77881", area: "Viman Nagar",   status: "moving",  speed: 38, since: 3,   seen: 0,  battery: 91, gps: true,  app: "1.4.2", km: 55.1, visits: 9, orders: 6, x: 74, y: 28, heading: 120, check: "08:56", late: false },
    { id: 5,  code: "FE-105", name: "Vikram Joshi",   phone: "98500 33219", area: "Shivajinagar",  status: "offline", speed: 0,  since: 42,  seen: 42, battery: 12, gps: true,  app: "1.3.9", km: 22.4, visits: 4, orders: 2, x: 50, y: 40, heading: 0,   check: "09:05", late: false },
    { id: 6,  code: "FE-106", name: "Kavita Nair",    phone: "90110 55432", area: "Aundh",         status: "moving",  speed: 17, since: 9,   seen: 0,  battery: 55, gps: true,  app: "1.4.2", km: 37.8, visits: 6, orders: 4, x: 22, y: 30, heading: 300, check: "09:00", late: false },
    { id: 7,  code: "FE-107", name: "Sanjay Pawar",   phone: "98811 66778", area: "Kharadi",       status: "stopped", speed: 0,  since: 34,  seen: 2,  battery: 70, gps: true,  app: "1.4.2", km: 28.3, visits: 5, orders: 2, x: 86, y: 40, heading: 0,   check: "09:18", late: true },
    { id: 8,  code: "FE-108", name: "Neha Gupta",     phone: "97300 99812", area: "Swargate",      status: "moving",  speed: 29, since: 4,   seen: 0,  battery: 83, gps: true,  app: "1.4.2", km: 46.0, visits: 8, orders: 5, x: 52, y: 70, heading: 200, check: "08:58", late: false },
    { id: 9,  code: "FE-109", name: "Rohit Mehta",    phone: "96650 12890", area: "Pimpri",        status: "offduty", speed: 0,  since: 0,   seen: 95, battery: 100,gps: true,  app: "1.4.2", km: 0,    visits: 0, orders: 0, x: 12, y: 12, heading: 0,   check: "—",     late: false, leave: true },
    { id: 10, code: "FE-110", name: "Anjali Rao",     phone: "98234 77100", area: "Camp",          status: "stopped", speed: 0,  since: 7,   seen: 0,  battery: 47, gps: true,  app: "1.4.2", km: 26.7, visits: 6, orders: 3, x: 62, y: 52, heading: 0,   check: "09:07", late: false },
    { id: 11, code: "FE-111", name: "Manoj Yadav",    phone: "99700 41235", area: "Kondhwa",       status: "alert",   speed: 22, since: 2,   seen: 0,  battery: 66, gps: true,  app: "1.4.2", km: 33.5, visits: 4, orders: 1, x: 66, y: 82, heading: 160, check: "09:22", late: true, alertText: "Fake GPS" },
    { id: 12, code: "FE-112", name: "Pooja Shinde",   phone: "90284 33671", area: "Warje",         status: "moving",  speed: 12, since: 11,  seen: 1,  battery: 58, gps: true,  app: "1.4.2", km: 29.9, visits: 5, orders: 3, x: 16, y: 72, heading: 80,  check: "09:03", late: false },
  ];
  employees.forEach((e, i) => {
    e.color = AV[i % AV.length];
    e.initials = e.name.split(" ").map(s => s[0]).join("");
    e.email = e.name.toLowerCase().replace(" ", ".") + "@tracker.test";
    e.joined = ["12 Jan 2026", "03 Feb 2026", "18 Mar 2026", "01 Apr 2026", "22 Apr 2026", "05 May 2026"][i % 6];
    e.active = true;
  });

  const customers = [
    { id: 1, name: "Shree Ganesh Traders",    owner: "Ganesh Bhosale",  phone: "98220 10001", area: "Kothrud",      city: "Pune", visits: 14, last: "Today, 11:20",  deal: 184500, paid: 120000, rating: 4 },
    { id: 2, name: "Laxmi General Stores",    owner: "Suresh Agarwal",  phone: "98901 22002", area: "Baner",        city: "Pune", visits: 9,  last: "Today, 10:05",  deal: 96400,  paid: 96400,  rating: 5 },
    { id: 3, name: "Om Sai Electricals",      owner: "Ravi Thakur",     phone: "97654 33003", area: "Hadapsar",     city: "Pune", visits: 6,  last: "Yesterday",     deal: 58200,  paid: 30000,  rating: 3 },
    { id: 4, name: "City Mart",               owner: "Faisal Shaikh",   phone: "99223 44004", area: "Viman Nagar",  city: "Pune", visits: 11, last: "Today, 12:40",  deal: 212800, paid: 150000, rating: 4 },
    { id: 5, name: "New India Hardware",      owner: "Harish Patel",    phone: "98500 55005", area: "Shivajinagar", city: "Pune", visits: 4,  last: "3 days ago",    deal: 41000,  paid: 0,      rating: 2 },
    { id: 6, name: "Balaji Kirana",           owner: "Venkatesh Iyer",  phone: "90110 66006", area: "Aundh",        city: "Pune", visits: 8,  last: "Today, 09:50",  deal: 67350,  paid: 67350,  rating: 5 },
    { id: 7, name: "Sai Krupa Distributors",  owner: "Nitin Jadhav",    phone: "98811 77007", area: "Kharadi",      city: "Pune", visits: 12, last: "Today, 13:15",  deal: 301200, paid: 250000, rating: 4 },
    { id: 8, name: "Mahalaxmi Super Shop",    owner: "Deepa More",      phone: "97300 88008", area: "Swargate",     city: "Pune", visits: 7,  last: "Yesterday",     deal: 88900,  paid: 45000,  rating: 4 },
    { id: 9, name: "Royal Enterprises",       owner: "Imran Khan",      phone: "96650 99009", area: "Camp",         city: "Pune", visits: 5,  last: "Today, 11:55",  deal: 73600,  paid: 73600,  rating: 3 },
    { id: 10, name: "Gajanan Agencies",       owner: "Mahesh Gaikwad",  phone: "98234 10010", area: "Kondhwa",      city: "Pune", visits: 3,  last: "4 days ago",    deal: 22400,  paid: 10000,  rating: 3 },
  ];

  const categories = ["Scooters", "Batteries", "Chargers", "Accessories"];
  const catInfo = {
    Scooters:    { icon: "electric_scooter", bg: "linear-gradient(135deg,#2f7a4d,#7fb98f)", slug: "scooters" },
    Batteries:   { icon: "battery_charging_full", bg: "linear-gradient(135deg,#5b4fb0,#a79bf0)", slug: "batteries" },
    Chargers:    { icon: "electrical_services", bg: "linear-gradient(135deg,#b4632a,#e7b27f)", slug: "chargers" },
    Accessories: { icon: "sports_motorsports", bg: "linear-gradient(135deg,#3a7d7a,#8cc7c2)", slug: "accessories" },
  };
  // v1 fields (app): category, name, sku, short description, specs, images, brochure, active, sort.
  // mrp = website "starting price" (Step 16); the app never shows prices.
  const products = [
    { id: 1, sku: "SC-X1",  name: "Volt X1",                   cat: "Scooters",    mrp: 89999,  active: true,  qty: 62, deal: 5022000, paid: 3810000, visits: 48, short: "High-speed electric scooter, 120 km range", imgs: 6, specs: 14, colours: ["#1d1f22", "#c8102e", "#f2f2f2"], brochure: true,  updated: "Today, 10:12", by: "Tanvi Kapoor", sort: 1 },
    { id: 2, sku: "SC-X1P", name: "Volt X1 Pro",               cat: "Scooters",    mrp: 114999, active: true,  qty: 38, deal: 3934000, paid: 2950000, visits: 33, short: "Graphene battery, 3 riding modes, 150 km", imgs: 8, specs: 18, colours: ["#0b3d91", "#1d1f22"], brochure: true,  updated: "Yesterday", by: "Tanvi Kapoor", sort: 2 },
    { id: 3, sku: "SC-CL",  name: "City Lite",                 cat: "Scooters",    mrp: 69999,  active: true,  qty: 55, deal: 3465000, paid: 2700000, visits: 41, short: "Low-speed, no licence needed, 80 km", imgs: 4, specs: 11, colours: ["#ffd23f", "#f2f2f2", "#2f7a4d"], brochure: false, updated: "02 Dec 2026", by: "Arjun Mehra", sort: 3 },
    { id: 4, sku: "SC-CG",  name: "Cargo 250",                 cat: "Scooters",    mrp: 124999, active: true,  qty: 21, deal: 2362000, paid: 2010000, visits: 19, short: "Delivery scooter, 250 kg load", imgs: 0, specs: 9,  colours: ["#4a5568"], brochure: true,  updated: "28 Nov 2026", by: "Tanvi Kapoor", sort: 4 },
    { id: 5, sku: "BT-G32", name: "Graphene battery 60V 32Ah", cat: "Batteries",   mrp: 32000,  active: true,  qty: 44, deal: 1267000, paid: 902000,  visits: 26, short: "Replacement pack, 2-year warranty", imgs: 2, specs: 7,  colours: [], brochure: false, updated: "20 Nov 2026", by: "Tanvi Kapoor", sort: 5 },
    { id: 6, sku: "BT-L30", name: "Lithium battery 60V 30Ah",  cat: "Batteries",   mrp: 41000,  active: true,  qty: 30, deal: 1107000, paid: 1107000, visits: 18, short: "LFP pack, 3-year warranty", imgs: 3, specs: 0,  colours: [], brochure: false, updated: "20 Nov 2026", by: "Tanvi Kapoor", sort: 6 },
    { id: 7, sku: "CH-10A", name: "Fast charger 10A",          cat: "Chargers",    mrp: 6500,   active: true,  qty: 70, deal: 409000,  paid: 380000,  visits: 37, short: "0–80% in 2.5 hours", imgs: 1, specs: 5,  colours: [], brochure: false, updated: "11 Nov 2026", by: "Arjun Mehra", sort: 7 },
    { id: 8, sku: "AC-HLM", name: "Helmet (ISI)",              cat: "Accessories", mrp: 1800,   active: false, qty: 120, deal: 194000, paid: 194000,  visits: 22, short: "Half-face, ISI marked", imgs: 0, specs: 3,  colours: ["#1d1f22"], brochure: false, updated: "03 Oct 2026", by: "Arjun Mehra", sort: 8 },
  ];
  const outcomes = { order: ["Order", "success", "shopping_bag"], follow: ["Follow-up", "info", "event_repeat"], no: ["Not interested", "neutral", "do_not_disturb_on"], closed: ["Shop closed", "warn", "storefront"] };
  const visits = [
    { id: 2041, emp: 1,  cust: 1, time: "Today, 11:20", outcome: "order",  deal: 43500, paid: 30000, mode: "Online", rating: 4, far: false, photos: 2 },
    { id: 2040, emp: 4,  cust: 4, time: "Today, 12:40", outcome: "order",  deal: 56700, paid: 56700, mode: "Cash",   rating: 5, far: false, photos: 3 },
    { id: 2039, emp: 7,  cust: 7, time: "Today, 13:15", outcome: "order",  deal: 75600, paid: 50000, mode: "Online", rating: 4, far: false, photos: 2 },
    { id: 2038, emp: 2,  cust: 2, time: "Today, 10:05", outcome: "follow", deal: 0,     paid: 0,     mode: "—",      rating: 4, far: false, photos: 1 },
    { id: 2037, emp: 11, cust: 10,time: "Today, 11:42", outcome: "order",  deal: 22400, paid: 10000, mode: "Cash",   rating: 3, far: true,  photos: 1 },
    { id: 2036, emp: 6,  cust: 6, time: "Today, 09:50", outcome: "order",  deal: 18450, paid: 18450, mode: "Online", rating: 5, far: false, photos: 2 },
    { id: 2035, emp: 10, cust: 9, time: "Today, 11:55", outcome: "no",     deal: 0,     paid: 0,     mode: "—",      rating: 2, far: false, photos: 1 },
    { id: 2034, emp: 8,  cust: 8, time: "Today, 10:30", outcome: "order",  deal: 31800, paid: 15000, mode: "Cash",   rating: 4, far: false, photos: 2 },
    { id: 2033, emp: 3,  cust: 3, time: "Today, 10:12", outcome: "closed", deal: 0,     paid: 0,     mode: "—",      rating: 1, far: false, photos: 1 },
    { id: 2032, emp: 12, cust: 1, time: "Today, 09:40", outcome: "follow", deal: 0,     paid: 0,     mode: "—",      rating: 3, far: false, photos: 1 },
    { id: 2031, emp: 1,  cust: 5, time: "Yesterday, 17:10", outcome: "order", deal: 41000, paid: 0,  mode: "—",      rating: 2, far: false, photos: 2 },
    { id: 2030, emp: 4,  cust: 7, time: "Yesterday, 15:22", outcome: "order", deal: 92000, paid: 80000, mode: "Online", rating: 5, far: false, photos: 3 },
    { id: 2029, emp: 2,  cust: 6, time: "Yesterday, 14:05", outcome: "order", deal: 26800, paid: 26800, mode: "Cash", rating: 4, far: false, photos: 2 },
    { id: 2028, emp: 8,  cust: 3, time: "Yesterday, 12:48", outcome: "follow",deal: 0,     paid: 0,  mode: "—",      rating: 3, far: true,  photos: 1 },
  ];

  const alertTypes = {
    gps_off:    ["GPS switched off", "location_off", "alert"],
    fake_gps:   ["Fake GPS detected", "wrong_location", "alert"],
    perm_off:   ["Location permission off", "block", "alert"],
    no_contact: ["No contact for 30+ min", "cloud_off", "warn"],
    battery:    ["Battery below 15%", "battery_alert", "warn"],
    late:       ["Late check-in", "schedule", "warn"],
    far_visit:  ["Visit > 100 m from store", "wrong_location", "info"],
    old_app:    ["Old app version", "system_update", "info"],
  };
  const alerts = [
    { id: 311, emp: 11, type: "fake_gps",   at: "13:41", ago: "2 min ago",  open: true,  sev: "High" },
    { id: 310, emp: 3,  type: "gps_off",    at: "13:31", ago: "12 min ago", open: true,  sev: "High" },
    { id: 309, emp: 5,  type: "no_contact", at: "13:01", ago: "42 min ago", open: true,  sev: "Medium" },
    { id: 308, emp: 5,  type: "battery",    at: "12:48", ago: "55 min ago", open: true,  sev: "Medium" },
    { id: 307, emp: 11, type: "far_visit",  at: "11:42", ago: "2 h ago",    open: true,  sev: "Low" },
    { id: 306, emp: 3,  type: "late",       at: "09:34", ago: "4 h ago",    open: false, sev: "Low" },
    { id: 305, emp: 7,  type: "late",       at: "09:18", ago: "4 h ago",    open: false, sev: "Low" },
    { id: 304, emp: 5,  type: "old_app",    at: "09:05", ago: "5 h ago",    open: false, sev: "Low" },
    { id: 303, emp: 2,  type: "perm_off",   at: "Yesterday 16:20", ago: "Yesterday", open: false, sev: "High" },
  ];

  const staff = [
    { id: 1, name: "Arjun Mehra",    email: "arjun@tracker.test",   role: "Super Admin",       twofa: true,  last: "Now",            active: true },
    { id: 2, name: "Meera Iyer",     email: "meera@tracker.test",   role: "Manager",           twofa: true,  last: "12 min ago",     active: true },
    { id: 3, name: "Karan Bedi",     email: "karan@tracker.test",   role: "Manager",           twofa: true,  last: "1 h ago",        active: true },
    { id: 4, name: "Shalini Verma",  email: "shalini@tracker.test", role: "HR",                twofa: true,  last: "Yesterday",      active: true },
    { id: 5, name: "Dev Malhotra",   email: "dev@tracker.test",     role: "Sales Coordinator", twofa: false, last: "Never (temp password)", active: true },
    { id: 6, name: "Tanvi Kapoor",   email: "tanvi@tracker.test",   role: "Website Editor",    twofa: true,  last: "3 days ago",     active: false },
  ];
  staff.forEach((s, i) => { s.color = AV[(i + 3) % AV.length]; s.initials = s.name.split(" ").map(x => x[0]).join(""); });

  const roles = [
    { key: "super_admin",       name: "Super Admin",       users: 1, desc: "Everything, including roles, app releases and settings", system: true },
    { key: "manager",           name: "Manager",           users: 2, desc: "Live map, employees, attendance, visits, alerts, reports" },
    { key: "hr",                name: "HR",                users: 1, desc: "Employees, attendance, holidays, distance & time report" },
    { key: "sales_coordinator", name: "Sales Coordinator", users: 1, desc: "Customers, visit reports, sales report; products view only" },
    { key: "website_editor",    name: "Website Editor",    users: 1, desc: "Products and categories (app list now, website in Step 16)" },
  ];

  // App releases (Android APK, sideloaded). versionCode always goes up.
  const releases = [
    { code: 43, name: "1.4.3", status: "draft",     source: "github", by: "GitHub Actions", at: "Today, 09:41", size: "18.6 MB", sha: "a3:9f:5c:…:e1:07", sigOk: true, run: "#214", tag: "android-v1.4.3", notes: "Faster visit photo upload. Fix: break timer after phone restart." },
    { code: 42, name: "1.4.2", status: "live",      source: "github", by: "Arjun Mehra",    at: "28 Nov 2026, 18:05", size: "18.4 MB", sha: "a3:9f:5c:…:e1:07", sigOk: true, run: "#201", tag: "android-v1.4.2", notes: "Offline store list. Shows 'Update required' screen.", installs: 10 },
    { code: 41, name: "1.4.1", status: "archived",  source: "manual", by: "Arjun Mehra",    at: "12 Nov 2026, 11:20", size: "18.1 MB", sha: "a3:9f:5c:…:e1:07", sigOk: true, notes: "Attendance check-in.", installs: 1 },
    { code: 39, name: "1.3.9", status: "archived",  source: "manual", by: "Arjun Mehra",    at: "30 Oct 2026, 16:02", size: "17.9 MB", sha: "a3:9f:5c:…:e1:07", sigOk: true, notes: "Battery saver fixes.", installs: 1 },
  ];

  const holidays = [
    { date: "25 Dec 2026", day: "Fri", name: "Christmas",          scope: "All employees", type: "Holiday" },
    { date: "26 Jan 2027", day: "Tue", name: "Republic Day",       scope: "All employees", type: "Holiday" },
    { date: "08 Dec 2026", day: "Tue", name: "Leave — family function", scope: "Rohit Mehta", type: "Leave" },
    { date: "06 Dec 2026", day: "Sun", name: "Leave — sick",       scope: "Rohit Mehta", type: "Leave" },
    { date: "14 Dec 2026", day: "Mon", name: "Leave — personal",   scope: "Kavita Nair", type: "Leave" },
    { date: "01 Jan 2027", day: "Fri", name: "New Year",           scope: "All employees", type: "Holiday" },
    { date: "19 Feb 2027", day: "Fri", name: "Shivaji Jayanti",    scope: "All employees", type: "Holiday" },
    { date: "11 Nov 2026", day: "Wed", name: "Diwali (Lakshmi Puja)", scope: "All employees", type: "Holiday" },
  ];

  // 12-month order value (₹ lakh) and visits
  const months = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
  const orderValue = [12.4, 14.1, 13.2, 16.8, 18.9, 17.2, 19.6, 22.3, 21.1, 23.8, 26.4, 24.9];
  const visitsWeek = [{ l: "Mon", v: 58 }, { l: "Tue", v: 71 }, { l: "Wed", v: 64 }, { l: "Thu", v: 77 }, { l: "Fri", v: 69 }, { l: "Sat", v: 82 }, { l: "Sun", v: 31 }];
  const kmWeek = [{ l: "Mon", v: 368 }, { l: "Tue", v: 402 }, { l: "Wed", v: 391 }, { l: "Thu", v: 425 }, { l: "Fri", v: 377 }, { l: "Sat", v: 412 }, { l: "Sun", v: 168 }];

  window.DEMO = { employees, customers, products, categories, catInfo, releases, visits, outcomes, alerts, alertTypes, staff, roles, holidays, months, orderValue, visitsWeek, kmWeek };
  window.emp = id => employees.find(e => e.id === id);
  window.cust = id => customers.find(c => c.id === id);
})();
