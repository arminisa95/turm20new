// Loads content from PHP backend and injects dynamic content into the page
// For World4You hosting with MySQL backend

(function () {
    const API_BASE = 'https://www.sommertheaterlinz.at/api';

    const DEFAULT_TERMINE_2027 = [
        { id: 'h27-1',  day: 'Samstag',    date: '10.07.', rawDate: '2027-07-10', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-c9bf8c69e2', soldOut: false },
        { id: 'h27-2',  day: 'Sonntag',    date: '11.07.', rawDate: '2027-07-11', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-fd68758619', soldOut: false },
        { id: 'h27-3',  day: 'Mittwoch',   date: '14.07.', rawDate: '2027-07-14', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-caf28d397e', soldOut: false },
        { id: 'h27-4',  day: 'Donnerstag', date: '15.07.', rawDate: '2027-07-15', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-6c9ef547eb', soldOut: false },
        { id: 'h27-5',  day: 'Freitag',    date: '16.07.', rawDate: '2027-07-16', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-92d9c3335f', soldOut: false },
        { id: 'h27-6',  day: 'Samstag',    date: '17.07.', rawDate: '2027-07-17', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-6a8b7a0be1', soldOut: false },
        { id: 'h27-7',  day: 'Sonntag',    date: '18.07.', rawDate: '2027-07-18', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-34d762748e', soldOut: false },
        { id: 'h27-8',  day: 'Mittwoch',   date: '21.07.', rawDate: '2027-07-21', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-8554e11272', soldOut: false },
        { id: 'h27-9',  day: 'Donnerstag', date: '22.07.', rawDate: '2027-07-22', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-7f58884c5e', soldOut: false },
        { id: 'h27-10', day: 'Freitag',    date: '23.07.', rawDate: '2027-07-23', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-2652da699e', soldOut: false },
        { id: 'h27-11', day: 'Samstag',    date: '24.07.', rawDate: '2027-07-24', time: '19:30 Uhr', title: 'Hamlet – Prinzessin von Dänemark', ticketUrl: 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-27d677cd1a', soldOut: false }
    ];

    if (document.querySelector('.terminslider')) {
        generateGoogleEventsSchema(DEFAULT_TERMINE_2027);
    }

    fetch(`${API_BASE}/content.php?v=${Date.now()}`, { cache: 'no-cache' })
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                console.warn('Content API error:', data.error);
                return;
            }
            const slider = document.querySelector('.terminslider');
            if (slider && Array.isArray(data.termine)) {
                const isLegacy2026 = t =>
                    Boolean(t.title && /romeo|rotkäppchen|rotkaeppchen|secret sounds|facetas flamencas/i.test(t.title));

                const hasLegacy2026 = data.termine.some(isLegacy2026);
                if (!hasLegacy2026) {
                    let currentTermine = data.termine;

                    const showFilter = (slider.dataset.showFilter || '').trim().toLowerCase();
                    if (showFilter) {
                        currentTermine = currentTermine.filter(t =>
                            t.title && t.title.toLowerCase().includes(showFilter)
                        );
                    }

                    renderTermine(currentTermine);
                }
            }
            if (Array.isArray(data.programs) && data.programs.some(p => p.season)) {
                renderPrograms(data.programs);
            }
            if (document.querySelector('.video-hero') || document.querySelector('.video-grid')) {
                renderVideos(data.videos);
            }
        })
        .catch(err => {
            console.warn('Could not load dynamic content:', err);
        });

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function normalizeProgramUrl(url) {
        const raw = String(url || '').trim();
        if (!raw) return '#';
        if (/^(?:javascript|data|vbscript):/i.test(raw)) return '#';
        if (/^https?:\/\//i.test(raw) || raw.startsWith('#') || raw.startsWith('mailto:')) {
            return raw;
        }
        if (/^[a-z][a-z0-9+.-]*:/i.test(raw)) return '#';
        return raw.replace(/^index\.html$/i, '/').replace(/\.html$/i, '');
    }

    function buildProgramCard(p) {
        const href = normalizeProgramUrl(p.url);
        const isExternal = /^https?:\/\//i.test(href);
        const targetAttrs = isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
        const imgHtml = p.imageUrl
            ? `<img src="${escapeHtml(p.imageUrl)}" alt="${escapeHtml(p.title)}" class="program-card-image" loading="lazy">`
            : '';
        return `
            <a href="${escapeHtml(href || '#')}"${targetAttrs} class="program-card">
                <h3>${escapeHtml(p.title)}</h3>
                ${imgHtml}
                <p>${escapeHtml(p.subtitle)}</p>
            </a>`;
    }

    function renderPrograms(programs) {
        const byOrder = (a, b) => (a.sortOrder || 0) - (b.sortOrder || 0);

        const homeGrid = document.querySelector('#program .program-cards');
        if (homeGrid) {
            const items2027 = programs.filter(p => p.season === '2027').sort(byOrder);
            if (items2027.length > 0) {
                const cards = items2027.slice(0, 4).map(buildProgramCard);
                while (cards.length < 4) {
                    cards.push('<div class="program-card program-card--placeholder" aria-hidden="true"><span class="program-card-dots">...</span></div>');
                }
                homeGrid.innerHTML = cards.join('');
            }
        }

        const archivGrid = document.querySelector('#archiv-2026 .program-cards');
        if (archivGrid) {
            const items2026 = programs.filter(p => p.season === '2026').sort(byOrder);
            if (items2026.length > 0) {
                archivGrid.innerHTML = items2026.map(buildProgramCard).join('');
            }
        }
    }

    function renderTermine(termine) {
        const slider = document.querySelector('.terminslider');
        if (!slider || !termine) return;

        const groups = {};
        const groupOrder = [];
        termine.forEach(t => {
            if (!groups[t.title]) {
                groups[t.title] = [];
                groupOrder.push(t.title);
            }
            groups[t.title].push(t);
        });

        const terminCard = t => `
            <div class="terminwrap">
                <div class="termin${t.soldOut ? ' sold-out' : ''}">
                    ${t.soldOut
                        ? `<span class="sold-out-label">
                                <h4>${t.day}</h4>
                                <h3>${t.date}</h3>
                                ${t.time ? `<p class="event-time">${t.time}</p>` : ''}
                                <p>Ausverkauft</p>
                           </span>`
                        : (t.ticketUrl
                            ? `<a href="${t.ticketUrl}" target="_blank" rel="noopener noreferrer">
                                    <h4>${t.day}</h4>
                                    <h3>${t.date}</h3>
                                    ${t.time ? `<p class="event-time">${t.time}</p>` : ''}
                                    <p>Ticket sichern</p>
                               </a>`
                            : `<span class="sold-out-label">
                                    <h4>${t.day}</h4>
                                    <h3>${t.date}</h3>
                                    ${t.time ? `<p class="event-time">${t.time}</p>` : ''}
                                    <p>In Kürze verfügbar</p>
                               </span>`)
                    }
                </div>
            </div>`;

        const sortOrder = ['Hamlet – Prinzessin von Dänemark', 'Hamlet - Prinzessin von Dänemark'];
        groupOrder.sort((a, b) => {
            const ia = sortOrder.indexOf(a);
            const ib = sortOrder.indexOf(b);
            return (ia === -1 ? 99 : ia) - (ib === -1 ? 99 : ib);
        });

        slider.innerHTML = groupOrder.map(title => `
            <div class="termin-gruppe">
                <h3 class="termin-monat">${title}</h3>
                <div class="termin-gruppe-cards">
                    ${groups[title].map(terminCard).join('')}
                </div>
            </div>
        `).join('');

        generateGoogleEventsSchema(termine);
    }

    function generateGoogleEventsSchema(termine) {
        const existingScript = document.getElementById('google-events-schema');
        if (existingScript) existingScript.remove();

        if (!termine || termine.length === 0) return;

        const imageMap = {
            'Hamlet – Prinzessin von Dänemark': 'https://www.sommertheaterlinz.at/img/programm/hamlet/hamlet-auge-2027.jpeg',
            'Hamlet - Prinzessin von Dänemark': 'https://www.sommertheaterlinz.at/img/programm/hamlet/hamlet-auge-2027.jpeg'
        };

        const schemas = termine.map(t => {
            let datePart = t.rawDate;
            if (!datePart && t.date) {
                const match = t.date.match(/^(\d{2})\.(\d{2})\.?$/);
                datePart = match ? `2027-${match[2]}-${match[1]}` : '2027-07-10';
            }
            datePart = datePart || '2027-07-10';

            let timePart = t.time ? t.time.replace(/\s*Uhr/i, '').trim() : '19:30';
            timePart = timePart.replace('.', ':');
            if (!timePart.includes(':')) timePart += ':00';

            const startISO = `${datePart}T${timePart}:00+02:00`;
            const cleanTitle = t.title.replace(' - Turm 20', '');

            return {
                "@context": "https://schema.org",
                "@type": "TheaterEvent",
                "name": cleanTitle,
                "startDate": startISO,
                "location": {
                    "@type": "Place",
                    "name": "Sommertheater am Turm 20",
                    "address": {
                        "@type": "PostalAddress",
                        "streetAddress": "Kreuzweg 42",
                        "addressLocality": "Linz",
                        "postalCode": "4040",
                        "addressCountry": "AT"
                    }
                },
                "image": imageMap[cleanTitle] || 'https://www.sommertheaterlinz.at/img/programm/hamlet/hamlet-auge-2027.jpeg',
                "description": `Aufführung von "${cleanTitle}" im malerischen Sommertheater am Turm 20 in Linz.`,
                "offers": {
                    "@type": "Offer",
                    "url": t.ticketUrl || "https://www.sommertheaterlinz.at/#termine",
                    "priceCurrency": "EUR",
                    "availability": t.soldOut ? "https://schema.org/SoldOut" : "https://schema.org/InStock"
                }
            };
        });

        const script = document.createElement('script');
        script.id = 'google-events-schema';
        script.type = 'application/ld+json';
        script.text = JSON.stringify(schemas);
        document.head.appendChild(script);
    }

    function renderVideos(videos) {
        if (!videos) return;

        const heroSection = document.querySelector('.video-hero');
        if (heroSection && videos.hero) {
            const h = videos.hero;
            const videoEl = heroSection.querySelector('.hero-video source');
            const titleEl = heroSection.querySelector('.video-hero-content h1');
            const subtitleEl = heroSection.querySelector('.video-hero-content p');

            if (videoEl) videoEl.src = h.url;
            if (titleEl) titleEl.textContent = h.title || 'Turm 20';
            if (subtitleEl) subtitleEl.textContent = h.subtitle || 'Theater & Kulturverein · Linz';

            const video = heroSection.querySelector('.hero-video');
            if (video) video.load();
        }

        const grid = document.querySelector('.video-grid');
        if (grid && videos.grid) {
            grid.innerHTML = videos.grid.map(v => `
                <div class="video-item">
                    <video controls preload="metadata">
                        <source src="${v.url}" type="video/mp4">
                    </video>
                    <p>${v.title}</p>
                </div>
            `).join('');
        }
    }
})();
