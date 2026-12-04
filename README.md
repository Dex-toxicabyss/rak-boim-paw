<div align="center">

# 🌐 Dex-toxicabyss.github.io — Personal Portfolio

**Interactive 3D & Web Developer Portfolio of Raffata Izacky Yuargya Aletama**

<p>
<a href="https://www.google.com/search?q=https://dex-toxicabyss.github.io/" target="\_blank">
<img src="https://img.shields.io/badge/Live%20Site-dex--toxicabyss.github.io-0284C7?style=for-the-badge&logo=githubpages&logoColor=white" alt="Live Site" />
</a>
<img src="https://img.shields.io/badge/Three.js-3D%20Scroll%20World-000000?style=for-the-badge&logo=threedotjs&logoColor=white" alt="Three.js" />
<img src="https://img.shields.io/badge/HTML5-CSS3%20%26%20ES%20Modules-E34F26?style=for-the-badge&logo=html5&logoColor=white" alt="HTML5 & ES Modules" />
<img src="https://img.shields.io/badge/License-MIT-10B981?style=for-the-badge" alt="MIT License" />
</p>

<p>
<a href="#-about-this-portfolio">About</a> •
<a href="#-key-features">Features</a> •
<a href="#-scenes--content-highlights">Scenes</a> •
<a href="#-local-development">Local Setup</a> •
<a href="#-connect">Connect</a>
</p>

</div>

## ✨ About This Portfolio

**`Dex-toxicabyss.github.io`** is the personal web portfolio of **Raffata Izacky Yuargya Aletama**, an undergraduate **Information Systems** student at **Telkom University Jakarta** (`S1-SI-KJ-25-02`).

Built with **Three.js** and vanilla **ES Modules** (zero build step), the site turns a standard developer profile into a **scroll-scrubbed 3D fly-through experience**—guiding visitors across five interactive 3D dioramas showcasing full-stack web applications, relational database designs, cybersecurity certifications, and product engineering work.

## 🚀 Key Features

* **Scroll-Scrubbed 3D Camera Flight** — Uses `THREE.CatmullRomCurve3` to smoothly fly the camera across 5 distinct 3D scenes as you scroll, paired with subtle cursor parallax.

* **Glassmorphic HUD & Telemetry** — Fixed frosted-glass navigation bar, real-time flight progress indicator (`0%–100%`), and a clickable side chapter rail for instant scene jumping.

* **Zero-Build Architecture** — Pure HTML5, CSS3, and native JavaScript ES Modules (`importmap`), making it fast to load and effortless to deploy on **GitHub Pages**.

* **Responsive Design** — Adapts cleanly between desktop widescreen and mobile viewports.

## 🗺️ Scenes & Content Highlights

| Scene | Diorama Focus | What's Showcased | 
| ----- | ----- | ----- | 
| **01 · Tech Desk** | Hero & Identity | Academic background at Telkom University Jakarta, core focus, and quick stats (`13+` repos, `4` certifications, Semester 4 internship goal). | 
| **02 · Laravel & DB Lab** | Full-Stack & Schemas | `TelkomLibrary` & `CeLOE LMS` (Laravel 12, RBAC, Storage, CSV Export), `SIM Gudang Laundry`, `Si-Akademik RBAC`, and `SiLibrary` Chen ERD. | 
| **03 · Security & Network** | Infra & Certifications | **Google AI Professional**, **Google Agile Essentials**, **Google Cybersecurity**, & **Cisco Intro to Cybersecurity**, plus Docker/Linux/Packet Tracer. | 
| **04 · Product & Multi-Lang** | Design & OOP | **SmartKantin** (*CPO, PM & CEO* Design Thinking concept), **C# (.NET)** E-Commerce CRUD, **Python** Discord Bot, **Java OOP**, & WHO Data Analysis. | 
| **05 · Internship Portal** | Call to Action | Direct links to GitHub repositories, LinkedIn, and email for **Semester 4 Internship** and collaboration opportunities. | 

## 📂 Project Structure

```
Dex-toxicabyss.github.io/
├── css/
│   └── styles.css       # Glassmorphic HUD, chapter rail, & responsive layout
├── js/
│   ├── data.js          # Camera spline waypoints & scene metadata
│   ├── world.js         # Three.js renderer, cyber grid, particles, & 5 3D dioramas
│   └── main.js          # Scroll progress binding & chapter navigation
├── index.html           # Entry point with Three.js ES module importmap
├── serve.bat            # Windows quick-launch script (http://127.0.0.1:8765/)
├── LICENSE              # MIT License
└── README.md            # Project documentation

```

## 💻 Local Development

Since the project uses ES Modules, serve it over a local HTTP server rather than opening `index.html` via `file://`:

```
# 1. Clone the repository
git clone https://github.com/Dex-toxicabyss/Dex-toxicabyss.github.io.git
cd Dex-toxicabyss.github.io

# 2. Run a local static server (Python 3)
python -m http.server 8765 --bind 127.0.0.1

```

Then open **`http://127.0.0.1:8765/`** in your browser (or double-click `serve.bat` on Windows).

## 📫 Connect

<p>
<a href="https://www.google.com/search?q=https://dex-toxicabyss.github.io/">
<img src="https://img.shields.io/badge/Portfolio-Live%20Demo-0284C7?style=for-the-badge&logo=googlechrome&logoColor=white" alt="Portfolio" />
</a>
<a href="https://github.com/Dex-toxicabyss">
<img src="https://img.shields.io/badge/GitHub-Dex--toxicabyss-181717?style=for-the-badge&logo=github&logoColor=white" alt="GitHub" />
</a>
<a href="https://www.linkedin.com/in/raffata-izacky-yuargya-aletama-248535388/">
<img src="https://img.shields.io/badge/LinkedIn-Raffata%20Aletama-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white" alt="LinkedIn" />
</a>
<a href="mailto:raffataizacky@gmail.com">
<img src="https://img.shields.io/badge/Email-raffataizacky%40gmail.com-EA4335?style=for-the-badge&logo=gmail&logoColor=white" alt="Email" />
</a>
</p>

<div align="center">
<sub>© 2026 <a href="https://github.com/Dex-toxicabyss">Raffata Izacky Yuargya Aletama</a> · Licensed under the <a href="LICENSE">MIT License</a></sub>
</div>