<!-- Chatbot Widget - Include this in all pages -->
<style>
    .chatbot-container {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
        font-family: 'Poppins', sans-serif;
    }

    .chatbot-toggle {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        cursor: pointer;
        box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }

    .chatbot-toggle:hover {
        transform: scale(1.1);
        box-shadow: 0 6px 25px rgba(102, 126, 234, 0.5);
    }

    .chatbot-toggle i {
        font-size: 24px;
        color: white;
    }

    .chatbot-window {
        position: absolute;
        bottom: 80px;
        right: 0;
        width: 380px;
        height: 500px;
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
        display: none;
        flex-direction: column;
        overflow: hidden;
    }

    .chatbot-window.active {
        display: flex;
        animation: slideUp 0.3s ease;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .chatbot-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .chatbot-header-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .chatbot-avatar {
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .chatbot-avatar i {
        font-size: 20px;
    }

    .chatbot-header-text h4 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
    }

    .chatbot-header-text span {
        font-size: 12px;
        opacity: 0.9;
    }

    .chatbot-close {
        background: none;
        border: none;
        color: white;
        cursor: pointer;
        font-size: 20px;
        padding: 5px;
        opacity: 0.8;
        transition: opacity 0.2s;
    }

    .chatbot-close:hover {
        opacity: 1;
    }

    .chatbot-messages {
        flex: 1;
        padding: 20px;
        overflow-y: auto;
        background: #f8f9fa;
    }

    .chat-message {
        margin-bottom: 15px;
        display: flex;
        flex-direction: column;
    }

    .chat-message.bot {
        align-items: flex-start;
    }

    .chat-message.user {
        align-items: flex-end;
    }

    .message-bubble {
        max-width: 80%;
        padding: 12px 16px;
        border-radius: 16px;
        font-size: 14px;
        line-height: 1.5;
    }

    .chat-message.bot .message-bubble {
        background: white;
        color: #333;
        border-bottom-left-radius: 4px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .chat-message.user .message-bubble {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-bottom-right-radius: 4px;
    }

    .message-time {
        font-size: 10px;
        color: #999;
        margin-top: 5px;
    }

    .chatbot-input {
        padding: 15px 20px;
        background: white;
        border-top: 1px solid #eee;
        display: flex;
        gap: 10px;
    }

    .chatbot-input input {
        flex: 1;
        padding: 12px 16px;
        border: 1px solid #e0e0e0;
        border-radius: 25px;
        font-size: 14px;
        outline: none;
        transition: border-color 0.2s;
    }

    .chatbot-input input:focus {
        border-color: #667eea;
    }

    .chatbot-input button {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        color: white;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s;
    }

    .chatbot-input button:hover {
        transform: scale(1.05);
    }

    .chatbot-input button:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .typing-indicator {
        display: flex;
        gap: 5px;
        padding: 12px 16px;
        background: white;
        border-radius: 16px;
        border-bottom-left-radius: 4px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        width: fit-content;
    }

    .typing-indicator span {
        width: 8px;
        height: 8px;
        background: #667eea;
        border-radius: 50%;
        animation: bounce 1.4s infinite ease-in-out;
    }

    .typing-indicator span:nth-child(1) { animation-delay: -0.32s; }
    .typing-indicator span:nth-child(2) { animation-delay: -0.16s; }

    @keyframes bounce {
        0%, 80%, 100% { transform: scale(0); }
        40% { transform: scale(1); }
    }

    .quick-replies {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }

    .quick-reply {
        padding: 8px 14px;
        background: white;
        border: 1px solid #667eea;
        border-radius: 20px;
        font-size: 12px;
        color: #667eea;
        cursor: pointer;
        transition: all 0.2s;
    }

    .quick-reply:hover {
        background: #667eea;
        color: white;
    }

    @media (max-width: 480px) {
        .chatbot-window {
            width: calc(100vw - 40px);
            height: 60vh;
            right: -10px;
        }
    }
</style>

<div class="chatbot-container">
    <div class="chatbot-window" id="chatbotWindow">
        <div class="chatbot-header">
            <div class="chatbot-header-info">
                <div class="chatbot-avatar">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="chatbot-header-text">
                    <h4>Travel Assistant</h4>
                    <span>Powered by AI</span>
                </div>
            </div>
            <button class="chatbot-close" onclick="toggleChatbot()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="chatbot-messages" id="chatMessages">
            <!-- Messages will be loaded from session storage or show welcome -->
        </div>
        <div class="chatbot-input">
            <input type="text" id="chatInput" placeholder="Type your message..." onkeypress="handleKeyPress(event)">
            <button onclick="sendMessage()" id="sendBtn">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
    <button class="chatbot-toggle" onclick="toggleChatbot()" id="chatToggle">
        <i class="fas fa-comment-dots"></i>
    </button>
</div>

<script>
    // Determine the correct API URL based on current location
    const CHATBOT_API_URL = (function() {
        const path = window.location.pathname;
        if (path.includes('/customer/views/')) {
            return '../chatbot-api.php';
        } else if (path.includes('/customer/')) {
            return 'chatbot-api.php';
        } else {
            return 'customer/chatbot-api.php';
        }
    })();
    
    let conversationHistory = [];
    let displayedMessages = [];
    let isTyping = false;
    let chatbotOpen = false;

    // Initialize chatbot on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadChatFromSession();
        
        // Restore chatbot open state
        if (sessionStorage.getItem('chatbotOpen') === 'true') {
            toggleChatbot();
        }
    });

    function loadChatFromSession() {
        // Load conversation history from sessionStorage
        const savedHistory = sessionStorage.getItem('chatConversationHistory');
        const savedMessages = sessionStorage.getItem('chatDisplayedMessages');
        
        if (savedHistory) {
            conversationHistory = JSON.parse(savedHistory);
        }
        
        if (savedMessages) {
            displayedMessages = JSON.parse(savedMessages);
            renderMessages();
        } else {
            showWelcomeMessage();
        }
    }

    function saveChatToSession() {
        sessionStorage.setItem('chatConversationHistory', JSON.stringify(conversationHistory));
        sessionStorage.setItem('chatDisplayedMessages', JSON.stringify(displayedMessages));
        sessionStorage.setItem('chatbotOpen', chatbotOpen.toString());
    }

    function showWelcomeMessage() {
        const messagesDiv = document.getElementById('chatMessages');
        messagesDiv.innerHTML = `
            <div class="chat-message bot">
                <div class="message-bubble">
                    Hello! 👋 I'm your Easy Travel assistant. How can I help you today?
                </div>
                <div class="quick-replies">
                    <button class="quick-reply" onclick="sendQuickReply('How do I book a tour?')">Book a tour</button>
                    <button class="quick-reply" onclick="sendQuickReply('What destinations do you offer?')">Destinations</button>
                    <button class="quick-reply" onclick="sendQuickReply('Tell me about pricing')">Pricing</button>
                    <button class="quick-reply" onclick="sendQuickReply('Contact support')">Support</button>
                </div>
            </div>
        `;
    }

    function renderMessages() {
        const messagesDiv = document.getElementById('chatMessages');
        
        if (displayedMessages.length === 0) {
            showWelcomeMessage();
            return;
        }
        
        messagesDiv.innerHTML = '';
        
        displayedMessages.forEach(msg => {
            const messageDiv = document.createElement('div');
            messageDiv.className = `chat-message ${msg.isUser ? 'user' : 'bot'}`;
            messageDiv.innerHTML = `
                <div class="message-bubble">${msg.text}</div>
                <span class="message-time">${msg.time}</span>
            `;
            messagesDiv.appendChild(messageDiv);
        });
        
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }

    function toggleChatbot() {
        const window = document.getElementById('chatbotWindow');
        const toggle = document.getElementById('chatToggle');
        window.classList.toggle('active');
        chatbotOpen = window.classList.contains('active');
        
        if (chatbotOpen) {
            toggle.innerHTML = '<i class="fas fa-times"></i>';
            document.getElementById('chatInput').focus();
            // Scroll to bottom when opening
            const messagesDiv = document.getElementById('chatMessages');
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        } else {
            toggle.innerHTML = '<i class="fas fa-comment-dots"></i>';
        }
        
        saveChatToSession();
    }

    function handleKeyPress(event) {
        if (event.key === 'Enter' && !isTyping) {
            sendMessage();
        }
    }

    function sendQuickReply(message) {
        document.getElementById('chatInput').value = message;
        sendMessage();
    }

    function addMessage(text, isUser = false) {
        const messagesDiv = document.getElementById('chatMessages');
        const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        
        // Remove welcome message with quick replies if it exists
        if (displayedMessages.length === 0) {
            messagesDiv.innerHTML = '';
        }
        
        const messageDiv = document.createElement('div');
        messageDiv.className = `chat-message ${isUser ? 'user' : 'bot'}`;
        
        messageDiv.innerHTML = `
            <div class="message-bubble">${text}</div>
            <span class="message-time">${time}</span>
        `;
        
        messagesDiv.appendChild(messageDiv);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
        
        // Save to displayed messages
        displayedMessages.push({ text, isUser, time });
        saveChatToSession();
    }

    function showTyping() {
        const messagesDiv = document.getElementById('chatMessages');
        const typingDiv = document.createElement('div');
        typingDiv.className = 'chat-message bot';
        typingDiv.id = 'typingIndicator';
        typingDiv.innerHTML = `
            <div class="typing-indicator">
                <span></span>
                <span></span>
                <span></span>
            </div>
        `;
        messagesDiv.appendChild(typingDiv);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }

    function hideTyping() {
        const typing = document.getElementById('typingIndicator');
        if (typing) typing.remove();
    }

    async function sendMessage() {
        const input = document.getElementById('chatInput');
        const message = input.value.trim();
        
        if (!message || isTyping) return;
        
        // Add user message
        addMessage(message, true);
        input.value = '';
        
        // Show typing indicator
        isTyping = true;
        document.getElementById('sendBtn').disabled = true;
        showTyping();
        
        try {
            const response = await fetch(CHATBOT_API_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    message: message,
                    conversation_history: conversationHistory
                }),
            });
            
            hideTyping();
            
            if (response.ok) {
                const data = await response.json();
                let botResponse = data.generated_text || "I'm here to help! Could you please rephrase your question?";
                
                // Store conversation history in OpenAI format
                conversationHistory.push({ role: 'user', content: message });
                conversationHistory.push({ role: 'assistant', content: botResponse });
                
                // Keep only last 10 messages (5 exchanges)
                if (conversationHistory.length > 10) {
                    conversationHistory = conversationHistory.slice(-10);
                }
                
                addMessage(botResponse);
            } else if (response.status === 503) {
                addMessage("I'm waking up! 😴 The AI model is loading. Please wait about 20 seconds and try again.");
            } else {
                const errorData = await response.json().catch(() => ({}));
                console.error('API Error:', errorData);
                addMessage("I'm having trouble connecting. Please try again in a moment.");
            }
        } catch (error) {
            hideTyping();
            console.error('Chatbot error:', error);
            addMessage("Sorry, I couldn't process your request. Please try again later.");
        }
        
        isTyping = false;
        document.getElementById('sendBtn').disabled = false;
    }
</script>
