<style>
    #chatbot-widget {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 360px;
        max-height: 520px;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        border-radius: 16px;
        box-shadow: 0 8px 32px rgba(0, 150, 136, 0.15), 0 2px 8px rgba(0,0,0,0.08);
        display: flex;
        flex-direction: column;
        z-index: 9999;
        overflow: hidden;
        font-family: 'IBM Plex Sans', sans-serif;
        transition: all 0.3s ease;
        border: 1px solid rgba(0, 150, 136, 0.12);
    }
    #chatbot-widget.minimized {
        height: 64px;
        width: 64px;
        border-radius: 50%;
        cursor: pointer;
    }
    #chatbot-header {
        background: linear-gradient(135deg, #00796b 0%, #009688 50%, #00d4bd 100%);
        color: white;
        padding: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(0, 150, 136, 0.3);
    }
    #chatbot-header h5 {
        margin: 0;
        font-size: 16px;
    }
    #chatbot-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    #chatbot-clear-btn {
        background: rgba(255,255,255,0.3);
        border: none;
        color: white;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 11px;
        cursor: pointer;
    }
    #chatbot-clear-btn:hover {
        background: rgba(255,255,255,0.5);
    }
    .quick-reply-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }
    .quick-reply-chip {
        background: linear-gradient(135deg, #e0f2f1 0%, #b2dfdb 100%);
        color: #004d40;
        border: 1px solid #80cbc4;
        border-radius: 16px;
        padding: 6px 12px;
        font-size: 12px;
        cursor: pointer;
        transition: all 0.2s;
        font-family: inherit;
    }
    .quick-reply-chip:hover {
        background: linear-gradient(135deg, #b2dfdb 0%, #80cbc4 100%);
        transform: translateY(-1px);
    }
    #chatbot-messages {
        flex-grow: 1;
        padding: 15px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-height: 280px;
        height: 350px;
        background: linear-gradient(180deg, #f1f8f8 0%, #e0f2f1 50%, #fafafa 100%);
    }
    .chat-message {
        max-width: 80%;
        padding: 10px 15px;
        border-radius: 15px;
        font-size: 14px;
        line-height: 1.4;
    }
    .chat-message.user {
        background: linear-gradient(135deg, #009688 0%, #00796b 100%);
        color: white;
        align-self: flex-end;
        border-bottom-right-radius: 0;
        box-shadow: 0 2px 8px rgba(0, 150, 136, 0.25);
    }
    .chat-message.bot {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        color: #334155;
        align-self: flex-start;
        border-bottom-left-radius: 0;
        border: 1px solid #e2e8f0;
    }
    .chat-message.bot a {
        color: #009688;
        text-decoration: underline;
    }
    .doctor-cards {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 6px;
    }
    .doctor-card {
        background: #fff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 13px;
    }
    .doctor-card .doctor-name {
        font-weight: 600;
        color: #00796b;
    }
    .doctor-card .doctor-spec {
        color: #64748b;
        font-size: 12px;
    }
    .doctor-card .doctor-fees {
        color: #009688;
        font-size: 12px;
        margin-top: 4px;
    }
    .chatbot-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    .chatbot-action-btn {
        display: inline-block;
        padding: 8px 14px;
        background: linear-gradient(135deg, #009688 0%, #00796b 100%);
        color: white !important;
        border-radius: 8px;
        font-size: 12px;
        text-decoration: none;
        cursor: pointer;
        border: none;
        font-family: inherit;
        box-shadow: 0 2px 6px rgba(0, 150, 136, 0.3);
    }
    .chatbot-action-btn:hover {
        background: linear-gradient(135deg, #00796b 0%, #004d40 100%);
        color: white !important;
        transform: translateY(-1px);
    }
    #chatbot-input-area {
        display: flex;
        padding: 10px;
        border-top: 1px solid #eee;
        background-color: #fff;
    }
    #chatbot-input {
        flex-grow: 1;
        border: 1px solid #ddd;
        border-radius: 20px;
        padding: 8px 15px;
        outline: none;
    }
    #chatbot-mic {
        background: transparent;
        color: #009688;
        border: none;
        width: 38px;
        height: 38px;
        margin-left: 5px;
        cursor: pointer;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 18px;
        transition: all 0.2s;
    }
    #chatbot-mic:hover { color: #00796b; transform: scale(1.1); }
    #chatbot-mic.recording {
        color: #e53935;
        animation: pulse 1.5s infinite;
    }
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.2); }
        100% { transform: scale(1); }
    }
    #chatbot-send {
        background: linear-gradient(135deg, #009688 0%, #00796b 100%);
        color: white;
        border: none;
        border-radius: 50%;
        width: 38px;
        height: 38px;
        margin-left: 10px;
        cursor: pointer;
        display: flex;
        justify-content: center;
        align-items: center;
        box-shadow: 0 2px 8px rgba(0, 150, 136, 0.35);
    }
    #chatbot-send:hover { opacity: 0.95; transform: scale(1.05); }
    #chatbot-toggle-icon {
        display: none;
        font-size: 24px;
    }
    #chatbot-widget.minimized #chatbot-header {
        height: 100%;
        justify-content: center;
        border-radius: 50%;
    }
    #chatbot-widget.minimized #chatbot-header h5,
    #chatbot-widget.minimized #chatbot-header span,
    #chatbot-widget.minimized #chatbot-header-actions,
    #chatbot-widget.minimized #chatbot-messages,
    #chatbot-widget.minimized #chatbot-input-area {
        display: none;
    }
    #chatbot-widget.minimized #chatbot-toggle-icon {
        display: block;
    }
    .typing-indicator {
        display: flex;
        gap: 4px;
        padding: 10px 15px;
        background: linear-gradient(135deg, #e0f2f1 0%, #b2dfdb 100%);
        border-radius: 15px;
        align-self: flex-start;
        border-bottom-left-radius: 0;
        width: fit-content;
    }
    .typing-indicator span {
        width: 6px;
        height: 6px;
        background-color: #009688;
        border-radius: 50%;
        animation: typing 1.4s infinite ease-in-out both;
    }
    .typing-indicator span:nth-child(1) { animation-delay: -0.32s; }
    .typing-indicator span:nth-child(2) { animation-delay: -0.16s; }
    @keyframes typing {
        0%, 80%, 100% { transform: scale(0); }
        40% { transform: scale(1); }
    }
    #chatbot-input:focus {
        border-color: #009688;
        box-shadow: 0 0 0 2px rgba(0, 150, 136, 0.25);
    }
    #chatbot-send:focus {
        outline: 2px solid #fff;
        outline-offset: 2px;
    }
    .quick-reply-chip:focus {
        outline: 2px solid #009688;
        outline-offset: 2px;
    }
    #chatbot-clear-btn:focus {
        outline: 2px solid #fff;
        outline-offset: 2px;
    }
    .chatbot-lang-btn, .chatbot-tips-btn {
        background: rgba(255,255,255,0.25);
        border: 1px solid rgba(255,255,255,0.5);
        color: white;
        padding: 4px 8px;
        border-radius: 6px;
        font-size: 11px;
        cursor: pointer;
    }
    .chatbot-lang-btn:hover, .chatbot-tips-btn:hover { background: rgba(255,255,255,0.4); }
    .chatbot-tip-bubble {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        border: 1px solid #f59e0b;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 12px;
        color: #92400e;
        margin-top: 8px;
    }
    @media (max-width: 400px) {
        #chatbot-widget {
            width: calc(100vw - 20px);
            max-width: 100%;
            left: 10px;
            right: 10px;
            bottom: 10px;
        }
        #chatbot-widget.minimized {
            width: 56px;
            height: 56px;
            left: auto;
            right: 10px;
            bottom: 10px;
        }
    }
</style>

<div id="chatbot-widget" class="minimized" role="dialog" aria-label="BOSS Assistant Chat" aria-live="polite">
    <div id="chatbot-header" onclick="toggleChatbot()" role="button" tabindex="0" aria-expanded="false" aria-label="Open chat">
        <h5><i class="fa fa-comments" aria-hidden="true"></i> BOSS Assistant</h5>
        <div id="chatbot-header-actions" onclick="event.stopPropagation()">
            <select id="chatbot-lang" class="chatbot-lang-btn" title="Language" onchange="setChatbotLang(this.value)">
                <option value="en">EN</option>
                <option value="hi">हिन्दी</option>
                <option value="ta">தமிழ்</option>
            </select>
            <button type="button" id="chatbot-sound-btn" class="chatbot-tips-btn" title="Toggle Voice Output" onclick="toggleSound(); event.stopPropagation();"><i class="fa fa-volume-up"></i></button>
            <button type="button" class="chatbot-tips-btn" title="AI Tips" onclick="showNextTip(); event.stopPropagation();">Tips</button>
            <button id="chatbot-clear-btn" type="button" title="Clear chat" onclick="clearChat()">Clear</button>
            <span><i class="fa fa-times"></i></span>
        </div>
        <i id="chatbot-toggle-icon" class="fa fa-comments"></i>
    </div>
    <div id="chatbot-messages" role="log" aria-label="Chat messages">
        <div class="chat-message bot" data-welcome="1" data-raw-text="Hello! I'm **BOSS Assistant**, your AI-powered hospital helper. I can help with doctors, appointments, services, contact & more in your language. What would you like to know?">Hello! I'm <strong>BOSS Assistant</strong>, your AI-powered hospital helper. I can help with doctors, appointments, services, contact & more in your language. What would you like to know?</div>
        <div id="chatbot-quick-replies" class="quick-reply-chips">
            <button type="button" class="quick-reply-chip" onclick="sendQuickReply('What can you help with?')" aria-label="Send: Menu">Menu</button>
            <button type="button" class="quick-reply-chip" onclick="sendQuickReply('Who are the available doctors?')" aria-label="Send: View doctors">View doctors</button>
            <button type="button" class="quick-reply-chip" onclick="sendQuickReply('How do I book an appointment?')" aria-label="Send: Book appointment">Book appointment</button>
            <button type="button" class="quick-reply-chip" onclick="sendQuickReply('Our services')" aria-label="Send: Services">Services</button>
            <button type="button" class="quick-reply-chip" onclick="sendQuickReply('Contact information')" aria-label="Send: Contact">Contact</button>
        </div>
    </div>
    <div id="chatbot-input-area">
        <input type="text" id="chatbot-input" placeholder="Type your message..." onkeypress="handleKeyPress(event)" aria-label="Chat message">
        <button id="chatbot-mic" onclick="toggleVoiceInput()" aria-label="Voice input" title="Click to speak"><i class="fa fa-microphone"></i></button>
        <button id="chatbot-send" onclick="sendMessage()" aria-label="Send message"><i class="fa fa-paper-plane"></i></button>
    </div>
</div>

<script>
    var CHATBOT_STORAGE_KEY = 'boss_chatbot_history';
    var CHATBOT_LANG = localStorage.getItem('boss_chatbot_lang') || 'en';
    var CHATBOT_TIPS = [
        'Tip: Use "Menu" to see all options I can help with.',
        'Tip: Ask in English, Hindi (हिन्दी), or Tamil (தமிழ்) - I understand all!',
        'Tip: Click action buttons to jump directly to any page.',
        'Tip: Press Escape to minimize the chat anytime.',
        'Tip: Type "doctors" to see specialists & fees instantly.',
        'Tip: Use quick reply chips for faster responses.',
        'Tip: Your chat history is saved during this session.'
    ];
    var CHATBOT_TIP_IDX = 0;
    var CHATBOT_QUICK_REPLIES = [
        'What can you help with?',
        'Check my symptoms',
        'Who are the available doctors?',
        'How do I book an appointment?',
        'Our services'
    ];

    var recognition;
    var isRecording = false;
    var isSoundEnabled = true;

    function toggleSound() {
        isSoundEnabled = !isSoundEnabled;
        var btn = document.getElementById('chatbot-sound-btn');
        if (btn) {
            btn.innerHTML = isSoundEnabled ? '<i class="fa fa-volume-up"></i>' : '<i class="fa fa-volume-off"></i>';
        }
        if (!isSoundEnabled && 'speechSynthesis' in window) {
            speechSynthesis.cancel();
        }
    }

    function speakText(text) {
        if (!isSoundEnabled || !('speechSynthesis' in window)) return;
        speechSynthesis.cancel();
        // Clean text for speech: remove HTML tags, markdown, and emojis
        var cleanText = text.replace(/<[^>]+>/g, '')
                            .replace(/\*\*/g, '')
                            .replace(/•/g, '. ')
                            .replace(/_/g, '')
                            .replace(/[\u{1F600}-\u{1F64F}\u{1F300}-\u{1F5FF}\u{1F680}-\u{1F6FF}\u{1F700}-\u{1F77F}\u{1F780}-\u{1F7FF}\u{1F800}-\u{1F8FF}\u{1F900}-\u{1F9FF}\u{1FA00}-\u{1FA6F}\u{1FA70}-\u{1FAFF}\u{2600}-\u{26FF}\u{2700}-\u{27BF}]/gu, '');
        var utterance = new SpeechSynthesisUtterance(cleanText);
        utterance.lang = 'en-US'; // Always use English voice as requested
        utterance.rate = 1.0;
        utterance.pitch = 1.0;
        speechSynthesis.speak(utterance);
    }

    function initSpeechRecognition() {
        var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            var micBtn = document.getElementById('chatbot-mic');
            if (micBtn) micBtn.style.display = 'none';
            return;
        }
        recognition = new SpeechRecognition();
        recognition.continuous = false;
        recognition.interimResults = false;
        
        recognition.onstart = function() {
            isRecording = true;
            var micBtn = document.getElementById('chatbot-mic');
            if (micBtn) micBtn.classList.add('recording');
            var input = document.getElementById('chatbot-input');
            if (input) input.placeholder = 'Listening...';
        };
        
        recognition.onresult = function(event) {
            var transcript = event.results[0][0].transcript;
            var input = document.getElementById('chatbot-input');
            if (input) {
                input.value = transcript;
                sendMessage();
            }
        };
        
        recognition.onerror = function(event) {
            console.error('Speech recognition error', event.error);
            stopVoiceInput();
        };
        
        recognition.onend = function() {
            stopVoiceInput();
        };
    }

    function toggleVoiceInput() {
        if (!recognition) initSpeechRecognition();
        if (!recognition) return;
        
        if (isRecording) {
            recognition.stop();
        } else {
            var langMap = {'en': 'en-US', 'hi': 'hi-IN', 'ta': 'ta-IN'};
            recognition.lang = langMap[CHATBOT_LANG] || 'en-US';
            try {
                recognition.start();
            } catch(e) {
                console.error(e);
            }
        }
    }

    function stopVoiceInput() {
        isRecording = false;
        var micBtn = document.getElementById('chatbot-mic');
        if (micBtn) micBtn.classList.remove('recording');
        var input = document.getElementById('chatbot-input');
        if (input) input.placeholder = 'Type your message...';
    }

    function getChatHistory() {
        try {
            var raw = sessionStorage.getItem(CHATBOT_STORAGE_KEY);
            return raw ? JSON.parse(raw) : [];
        } catch (e) { return []; }
    }

    function saveChatHistory() {
        var messagesDiv = document.getElementById('chatbot-messages');
        if (!messagesDiv) return;
        var msgs = [];
        var nodes = messagesDiv.querySelectorAll('.chat-message.user, .chat-message.bot');
        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            var text = node.getAttribute('data-raw-text') || (node.textContent || '').trim();
            if (!text || node.id === 'typing-indicator') continue;
            msgs.push({ role: node.classList.contains('user') ? 'user' : 'assistant', content: text });
        }
        try { sessionStorage.setItem(CHATBOT_STORAGE_KEY, JSON.stringify(msgs)); } catch (e) {}
    }

    function loadChatHistory() {
        var hist = getChatHistory();
        if (hist.length === 0) return false;
        var messagesDiv = document.getElementById('chatbot-messages');
        if (!messagesDiv) return false;
        messagesDiv.innerHTML = '';
        for (var i = 0; i < hist.length; i++) {
            var m = hist[i];
            appendMessage(m.role === 'user' ? 'user' : 'bot', m.content, { showChips: i === hist.length - 1 && m.role === 'assistant', skipSave: true });
        }
        return true;
    }

    function toggleChatbot() {
        const widget = document.getElementById('chatbot-widget');
        const header = document.getElementById('chatbot-header');
        widget.classList.toggle('minimized');
        var isOpen = !widget.classList.contains('minimized');
        header.setAttribute('aria-expanded', isOpen);
        header.setAttribute('aria-label', isOpen ? 'Close chat' : 'Open chat');
        if (isOpen) {
            document.getElementById('chatbot-input').focus();
            // Speak welcome message if it's the first time opening
            if (isSoundEnabled && document.querySelectorAll('.chat-message.bot').length === 1) {
                speakText("Hello! I'm BOSS Assistant, your AI-powered hospital helper. I can help with doctors, appointments, services, contact & more in your language. What would you like to know?");
            }
        } else {
            // Stop speaking if closed
            if ('speechSynthesis' in window) {
                speechSynthesis.cancel();
            }
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var widget = document.getElementById('chatbot-widget');
            if (widget && !widget.classList.contains('minimized')) {
                toggleChatbot();
            }
        }
    });
    var headerEl = document.getElementById('chatbot-header');
    if (headerEl) {
        headerEl.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleChatbot();
            }
        });
    }

    function clearChat() {
        const messagesDiv = document.getElementById('chatbot-messages');
        messagesDiv.innerHTML = '<div class="chat-message bot" data-welcome="1" data-raw-text="Hello! I\'m **BOSS Assistant**, your AI-powered hospital helper. I can help with doctors, appointments, services, contact & more. What would you like to know?">Hello! I\'m <strong>BOSS Assistant</strong>, your AI-powered hospital helper. I can help with doctors, appointments, services, contact & more. What would you like to know?</div>' +
            '<div id="chatbot-quick-replies" class="quick-reply-chips">' +
            CHATBOT_QUICK_REPLIES.map(function(q) {
                return '<button type="button" class="quick-reply-chip" onclick="sendQuickReply(\'' + q.replace(/'/g, "\\'") + '\')" aria-label="Send: ' + getChipLabel(q).replace(/"/g, '&quot;') + '">' + getChipLabel(q) + '</button>';
            }).join('') + '</div>';
        if (typeof saveChatHistory === 'function') saveChatHistory();
        if ('speechSynthesis' in window) speechSynthesis.cancel();
    }

    function getChipLabel(text) {
        var labels = {
            'What can you help with?': 'Menu',
            'Check my symptoms': 'Check symptoms',
            'Who are the available doctors?': 'View doctors',
            'How do I book an appointment?': 'Book appointment',
            'Our services': 'Services',
            'Contact information': 'Contact'
        };
        return labels[text] || text.substring(0, 20);
    }

    function sendQuickReply(text) {
        document.getElementById('chatbot-input').value = text;
        sendMessage();
    }

    function handleKeyPress(e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    }

    function sendMessage() {
        const input = document.getElementById('chatbot-input');
        const message = input.value.trim();
        if (!message) return;

        // Add user message to chat
        appendMessage('user', message);
        input.value = '';

        // Show typing indicator
        showTypingIndicator();

        saveChatHistory();
        var history = getChatHistory();
        var body = 'message=' + encodeURIComponent(message) + '&lang=' + encodeURIComponent(CHATBOT_LANG || 'en');
        if (history.length > 0) {
            body += '&messages=' + encodeURIComponent(JSON.stringify(history));
        }
        fetch('chatbot_api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: body
        })
        .then(response => response.json())
        .then(response => {
            removeTypingIndicator();
            if (response.status === 'success') {
                appendBotResponse(response);
            } else {
                appendErrorMessage(message);
            }
        })
        .catch(error => {
            removeTypingIndicator();
            appendErrorMessage(message);
        });
    }

    function parseLinks(text) {
        var urlRegex = /(https?:\/\/[^\s]+)/g;
        text = text.replace(urlRegex, '<a href="$1" target="_blank" rel="noopener">$1</a>');
        text = text.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        text = text.replace(/\n/g, '<br>');
        return text;
    }

    function appendBotResponse(response) {
        var existingChips = document.getElementById('chatbot-quick-replies');
        if (existingChips) existingChips.remove();
        var messagesDiv = document.getElementById('chatbot-messages');
        var wrap = document.createElement('div');
        wrap.className = 'chat-message bot';
        var text = response.message || '';
        wrap.setAttribute('data-raw-text', text);
        wrap.innerHTML = parseLinks(escapeHtml(text));
        if (response.type === 'doctors' && Array.isArray(response.data) && response.data.length > 0) {
            var cardsDiv = document.createElement('div');
            cardsDiv.className = 'doctor-cards';
            response.data.forEach(function(d) {
                var card = document.createElement('div');
                card.className = 'doctor-card';
                card.innerHTML = '<div class="doctor-name">Dr. ' + escapeHtml(d.name || '') + '</div>' +
                    '<div class="doctor-spec">' + escapeHtml(d.spec || '') + '</div>' +
                    '<div class="doctor-fees">Fee: Rs. ' + escapeHtml(String(d.fees || 0)) + '</div>';
                cardsDiv.appendChild(card);
            });
            wrap.appendChild(cardsDiv);
        }
        if (Array.isArray(response.actions) && response.actions.length > 0) {
            var actionsDiv = document.createElement('div');
            actionsDiv.className = 'chatbot-actions';
            response.actions.forEach(function(a) {
                var btn = document.createElement('a');
                btn.href = a.url || '#';
                btn.className = 'chatbot-action-btn';
                btn.textContent = a.label || 'Go';
                btn.target = '_self';
                if ((a.url || '').indexOf('http') === 0) btn.target = '_blank';
                actionsDiv.appendChild(btn);
            });
            wrap.appendChild(actionsDiv);
        }
        messagesDiv.appendChild(wrap);
        if (CHATBOT_QUICK_REPLIES.length > 0) {
            var chipsDiv = document.createElement('div');
            chipsDiv.id = 'chatbot-quick-replies';
            chipsDiv.className = 'quick-reply-chips';
            CHATBOT_QUICK_REPLIES.forEach(function(q) {
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'quick-reply-chip';
                chip.textContent = getChipLabel(q);
                chip.onclick = function() { sendQuickReply(q); };
                chip.setAttribute('aria-label', 'Send: ' + getChipLabel(q));
                chipsDiv.appendChild(chip);
            });
            messagesDiv.appendChild(chipsDiv);
        }
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
        saveChatHistory();
        
        // Speak the response
        if (text) {
            speakText(text);
        }
    }

    function escapeHtml(s) {
        if (!s) return '';
        var div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }

    function appendErrorMessage(lastMessage) {
        window._lastFailedMessage = lastMessage || '';
        var existingChips = document.getElementById('chatbot-quick-replies');
        if (existingChips) existingChips.remove();
        var messagesDiv = document.getElementById('chatbot-messages');
        var wrap = document.createElement('div');
        wrap.className = 'chat-message bot';
        wrap.id = 'chatbot-error-msg';
        wrap.innerHTML = 'Sorry, I encountered an error. <button type="button" class="chatbot-action-btn" style="margin-top:8px" onclick="retryLastMessage()">Retry</button>';
        messagesDiv.appendChild(wrap);
        var chipsDiv = document.createElement('div');
        chipsDiv.id = 'chatbot-quick-replies';
        chipsDiv.className = 'quick-reply-chips';
        CHATBOT_QUICK_REPLIES.forEach(function(q) {
            var chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'quick-reply-chip';
            chip.textContent = getChipLabel(q);
            chip.onclick = function() { sendQuickReply(q); };
            chip.setAttribute('aria-label', 'Send: ' + getChipLabel(q));
            chipsDiv.appendChild(chip);
        });
        messagesDiv.appendChild(chipsDiv);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
        
        speakText("Sorry, I encountered an error.");
    }

    function retryLastMessage() {
        var msg = window._lastFailedMessage || '';
        if (!msg) return;
        var errEl = document.getElementById('chatbot-error-msg');
        if (errEl) errEl.remove();
        var chips = document.getElementById('chatbot-quick-replies');
        if (chips) chips.remove();
        showTypingIndicator();
        var history = getChatHistory();
        var body = 'message=' + encodeURIComponent(msg) + '&lang=' + encodeURIComponent(CHATBOT_LANG || 'en');
        if (history.length > 0) body += '&messages=' + encodeURIComponent(JSON.stringify(history));
        fetch('chatbot_api.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body })
            .then(function(r) { return r.json(); })
            .then(function(response) {
                removeTypingIndicator();
                if (response.status === 'success') appendBotResponse(response);
                else appendErrorMessage(msg);
            })
            .catch(function() {
                removeTypingIndicator();
                appendErrorMessage(msg);
            });
    }

    function appendMessage(sender, text, options) {
        options = options || {};
        var existingChips = document.getElementById('chatbot-quick-replies');
        if (existingChips) existingChips.remove();

        const messagesDiv = document.getElementById('chatbot-messages');
        const msgDiv = document.createElement('div');
        msgDiv.className = 'chat-message ' + sender;
        msgDiv.setAttribute('data-raw-text', text);
        if (sender === 'bot') {
            msgDiv.innerHTML = parseLinks(escapeHtml(text));
        } else {
            msgDiv.textContent = text;
        }
        messagesDiv.appendChild(msgDiv);

        if (sender === 'bot' && options.showChips !== false) {
            const chipsDiv = document.createElement('div');
            chipsDiv.id = 'chatbot-quick-replies';
            chipsDiv.className = 'quick-reply-chips';
            CHATBOT_QUICK_REPLIES.forEach(function(q) {
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'quick-reply-chip';
                chip.textContent = getChipLabel(q);
                chip.onclick = function() { sendQuickReply(q); };
                chip.setAttribute('aria-label', 'Send: ' + getChipLabel(q));
                chipsDiv.appendChild(chip);
            });
            messagesDiv.appendChild(chipsDiv);
        }
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
        if (options.skipSave !== true && typeof saveChatHistory === 'function') saveChatHistory();
    }

    function showTypingIndicator() {
        const messagesDiv = document.getElementById('chatbot-messages');
        const indicator = document.createElement('div');
        indicator.className = 'typing-indicator';
        indicator.id = 'typing-indicator';
        indicator.innerHTML = '<span></span><span></span><span></span>';
        messagesDiv.appendChild(indicator);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }

    function removeTypingIndicator() {
        const indicator = document.getElementById('typing-indicator');
        if (indicator) {
            indicator.remove();
        }
    }

    function setChatbotLang(lang) {
        CHATBOT_LANG = lang || 'en';
        try { localStorage.setItem('boss_chatbot_lang', CHATBOT_LANG); } catch(e) {}
        
        // Update recognition language if it's currently active
        if (recognition && isRecording) {
            stopVoiceInput();
            toggleVoiceInput();
        }
    }

    function showNextTip() {
        var tip = CHATBOT_TIPS[CHATBOT_TIP_IDX % CHATBOT_TIPS.length];
        CHATBOT_TIP_IDX++;
        var existing = document.getElementById('chatbot-tip-bubble');
        if (existing) existing.remove();
        var wrap = document.createElement('div');
        wrap.className = 'chat-message bot';
        wrap.innerHTML = '<div class="chatbot-tip-bubble">💡 ' + escapeHtml(tip) + '</div>';
        wrap.id = 'chatbot-tip-bubble';
        var messagesDiv = document.getElementById('chatbot-messages');
        messagesDiv.appendChild(wrap);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }

    document.addEventListener('DOMContentLoaded', function() {
        var langEl = document.getElementById('chatbot-lang');
        if (langEl && CHATBOT_LANG) langEl.value = CHATBOT_LANG;
        if (loadChatHistory()) { saveChatHistory(); }
        
        var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            var micBtn = document.getElementById('chatbot-mic');
            if (micBtn) micBtn.style.display = 'none';
        }
    });
</script>