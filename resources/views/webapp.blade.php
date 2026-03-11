<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tug'ilgan kun</title>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            min-height: 100vh;
            background: #f0f4ff;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 24px 16px;
        }

        .header {
            text-align: center;
            margin-bottom: 24px;
        }

        .header .emoji { font-size: 56px; display: block; margin-bottom: 10px; }

        .header h1 {
            font-size: 22px;
            font-weight: 800;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        .header p {
            font-size: 13px;
            color: #888;
        }

        .card {
            background: white;
            border-radius: 24px;
            padding: 20px;
            width: 100%;
            max-width: 380px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.08);
        }

        /* Year & Month navigation */
        .nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .nav-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            background: #f0f4ff;
            color: #5b6ef5;
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .nav-btn:hover { background: #5b6ef5; color: white; }

        .nav-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }

        .nav-month {
            font-size: 17px;
            font-weight: 700;
            color: #1a1a2e;
        }

        .nav-year {
            font-size: 13px;
            color: #888;
            cursor: pointer;
            background: #f0f4ff;
            padding: 2px 10px;
            border-radius: 20px;
        }

        /* Year picker */
        .year-picker {
            display: none;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 16px;
            max-height: 200px;
            overflow-y: auto;
            justify-content: center;
        }

        .year-picker.show { display: flex; }

        .year-item {
            padding: 6px 14px;
            border-radius: 20px;
            border: 1px solid #e0e0e0;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            color: #333;
        }

        .year-item:hover { background: #f0f4ff; border-color: #5b6ef5; }
        .year-item.active { background: #5b6ef5; color: white; border-color: #5b6ef5; }

        /* Days grid */
        .days-header {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 4px;
            margin-bottom: 8px;
        }

        .day-name {
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            color: #aaa;
            padding: 4px 0;
        }

        .days-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 4px;
        }

        .day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 14px;
            cursor: pointer;
            color: #1a1a2e;
            transition: all 0.2s;
            font-weight: 500;
        }

        .day:hover { background: #f0f4ff; }
        .day.empty { cursor: default; }
        .day.today { color: #5b6ef5; font-weight: 800; }
        .day.selected {
            background: linear-gradient(135deg, #5b6ef5, #a78bfa);
            color: white;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(91,110,245,0.4);
        }

        .day.future {
            color: #ddd;
            cursor: not-allowed;
        }

        /* Selected display */
        .selected-display {
            margin-top: 20px;
            padding: 14px 20px;
            background: linear-gradient(135deg, #f0f4ff, #ede9fe);
            border-radius: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .selected-display .icon { font-size: 28px; }

        .selected-display .text { flex: 1; }

        .selected-display .label {
            font-size: 11px;
            color: #888;
            margin-bottom: 2px;
        }

        .selected-display .date {
            font-size: 17px;
            font-weight: 800;
            color: #1a1a2e;
        }

        .selected-display .days-left {
            font-size: 12px;
            color: #5b6ef5;
            font-weight: 600;
            margin-top: 2px;
        }

        /* Save button */
        .btn {
            width: 100%;
            max-width: 380px;
            margin-top: 16px;
            padding: 16px;
            background: linear-gradient(135deg, #5b6ef5, #a78bfa);
            border: none;
            border-radius: 16px;
            color: white;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 6px 20px rgba(91,110,245,0.35);
        }

        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn:not(:disabled):hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(91,110,245,0.45); }

        .success-screen {
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            min-height: 60vh;
            gap: 16px;
        }

        .success-screen .big-emoji { font-size: 80px; }
        .success-screen h2 { font-size: 24px; font-weight: 800; color: #1a1a2e; }
        .success-screen p { color: #888; font-size: 14px; }
    </style>
</head>
<body>
<div id="main">
    <div class="header">
        <span class="emoji">🎂</span>
        <h1>Tug'ilgan kun</h1>
        <p>Quyidan sanani tanlang 💕</p>
    </div>

    <div class="card">
        <div class="nav">
            <button class="nav-btn" onclick="prevMonth()">‹</button>
            <div class="nav-center">
                <span class="nav-month" id="monthName"></span>
                <span class="nav-year" id="yearDisplay" onclick="toggleYearPicker()"></span>
            </div>
            <button class="nav-btn" onclick="nextMonth()">›</button>
        </div>

        <div class="year-picker" id="yearPicker"></div>

        <div class="days-header">
            <div class="day-name">Du</div>
            <div class="day-name">Se</div>
            <div class="day-name">Ch</div>
            <div class="day-name">Pa</div>
            <div class="day-name">Ju</div>
            <div class="day-name">Sh</div>
            <div class="day-name">Ya</div>
        </div>

        <div class="days-grid" id="daysGrid"></div>

        <div class="selected-display" id="selectedDisplay" style="display:none">
            <div class="icon">🎉</div>
            <div class="text">
                <div class="label">Tanlangan sana</div>
                <div class="date" id="selectedDateText"></div>
                <div class="days-left" id="daysLeftText"></div>
            </div>
        </div>
    </div>

    <button class="btn" id="saveBtn" onclick="saveBirthday()" disabled>
        💾 Saqlash
    </button>
</div>

<div class="success-screen" id="successScreen">
    <div class="big-emoji">🎊</div>
    <h2>Saqlandi!</h2>
    <p>Eslatmalar yoqildi 💕<br>Tez orada sizni eslatib turaman!</p>
</div>

<script>
    const tg = window.Telegram.WebApp;
    tg.ready();
    tg.expand();

    const MONTHS = ['Yanvar','Fevral','Mart','Aprel','May','Iyun','Iyul','Avgust','Sentabr','Oktabr','Noyabr','Dekabr'];
    const today = new Date();

    let currentYear = today.getFullYear();
    let currentMonth = today.getMonth();
    let selectedDate = null;

    // Existing birthday
    @if($user?->birthday)
    const existing = new Date('{{ \Carbon\Carbon::parse($user->birthday)->format('Y-m-d') }}');
    selectedDate = existing;
    currentYear = existing.getFullYear();
    currentMonth = existing.getMonth();
    @endif

    function renderCalendar() {
        document.getElementById('monthName').textContent = MONTHS[currentMonth];
        document.getElementById('yearDisplay').textContent = currentYear;

        const grid = document.getElementById('daysGrid');
        grid.innerHTML = '';

        const firstDay = new Date(currentYear, currentMonth, 1).getDay();
        const offset = firstDay === 0 ? 6 : firstDay - 1;
        const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

        for (let i = 0; i < offset; i++) {
            const empty = document.createElement('div');
            empty.className = 'day empty';
            grid.appendChild(empty);
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const btn = document.createElement('div');
            btn.className = 'day';
            btn.textContent = d;

            const thisDate = new Date(currentYear, currentMonth, d);
            const isToday = thisDate.toDateString() === today.toDateString();
            const isFuture = thisDate > today;
            const isSelected = selectedDate && thisDate.toDateString() === selectedDate.toDateString();

            if (isFuture) {
                btn.classList.add('future');
            } else {
                if (isToday) btn.classList.add('today');
                if (isSelected) btn.classList.add('selected');
                btn.onclick = () => selectDate(currentYear, currentMonth, d);
            }

            grid.appendChild(btn);
        }

        updateSelectedDisplay();
    }

    function selectDate(y, m, d) {
        selectedDate = new Date(y, m, d);
        document.getElementById('saveBtn').disabled = false;
        renderCalendar();
    }

    function updateSelectedDisplay() {
        const display = document.getElementById('selectedDisplay');
        if (!selectedDate) { display.style.display = 'none'; return; }

        display.style.display = 'flex';

        const dd = String(selectedDate.getDate()).padStart(2,'0');
        const mm = String(selectedDate.getMonth()+1).padStart(2,'0');
        const yyyy = selectedDate.getFullYear();
        document.getElementById('selectedDateText').textContent = `${dd}.${mm}.${yyyy}`;

        // Days until next birthday
        let next = new Date(today.getFullYear(), selectedDate.getMonth(), selectedDate.getDate());
        if (next <= today) next.setFullYear(today.getFullYear() + 1);
        const diff = Math.ceil((next - today) / (1000*60*60*24));
        document.getElementById('daysLeftText').textContent = `🎉 ${diff} kun qoldi`;
    }

    function prevMonth() {
        currentMonth--;
        if (currentMonth < 0) { currentMonth = 11; currentYear--; }
        renderCalendar();
    }

    function nextMonth() {
        const next = new Date(currentYear, currentMonth + 1, 1);
        if (next > today) return;
        currentMonth++;
        if (currentMonth > 11) { currentMonth = 0; currentYear++; }
        renderCalendar();
    }

    function toggleYearPicker() {
        const picker = document.getElementById('yearPicker');
        picker.classList.toggle('show');

        if (picker.classList.contains('show') && picker.innerHTML === '') {
            for (let y = today.getFullYear(); y >= 1950; y--) {
                const item = document.createElement('div');
                item.className = 'year-item' + (y === currentYear ? ' active' : '');
                item.textContent = y;
                item.onclick = () => {
                    currentYear = y;
                    picker.classList.remove('show');
                    renderCalendar();
                };
                picker.appendChild(item);
            }
        }
    }

    async function saveBirthday() {
        if (!selectedDate) return;

        const dd = String(selectedDate.getDate()).padStart(2,'0');
        const mm = String(selectedDate.getMonth()+1).padStart(2,'0');
        const yyyy = selectedDate.getFullYear();
        const birthday = `${dd}.${mm}.${yyyy}`;

        const btn = document.getElementById('saveBtn');
        btn.textContent = '⏳ Saqlanmoqda...';
        btn.disabled = true;

        try {
            const res = await fetch('/app/save', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    telegram_id: {{ $telegramId }},
                    birthday: birthday
                })
            });

            const data = await res.json();

            if (data.success) {
                document.getElementById('main').style.display = 'none';
                document.getElementById('successScreen').style.display = 'flex';
                setTimeout(() => tg.close(), 2000);
            }
        } catch(e) {
            btn.textContent = '💾 Saqlash';
            btn.disabled = false;
        }
    }

    renderCalendar();
</script>
</body>
</html>
