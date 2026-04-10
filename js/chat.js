// chat.js - Chat functionality

document.addEventListener('DOMContentLoaded', function() {
    const messagesDiv = document.getElementById('messages');
    const messageInput = document.getElementById('messageInput');
    const sendButton = document.getElementById('sendButton');
    const chatList = document.getElementById('chatList');
    
    // Sample chat data
    let currentChat = 'Group 1';
    const chats = {
        'Group 1': [
            { user: 'User1', message: 'Hello everyone!', time: '10:00' },
            { user: 'User2', message: 'Hi!', time: '10:01' }
        ],
        'Group 2': [
            { user: 'User3', message: 'Welcome to Group 2', time: '11:00' }
        ]
    };
    
    // Load messages for current chat
    function loadMessages() {
        messagesDiv.innerHTML = '';
        chats[currentChat].forEach(msg => {
            const msgDiv = document.createElement('div');
            msgDiv.className = 'message';
            msgDiv.innerHTML = `<strong>${msg.user}:</strong> ${msg.message} <small>${msg.time}</small>`;
            messagesDiv.appendChild(msgDiv);
        });
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }
    
    // Send message
    function sendMessage() {
        const message = messageInput.value.trim();
        if (message) {
            const now = new Date();
            const time = now.getHours() + ':' + now.getMinutes().toString().padStart(2, '0');
            chats[currentChat].push({ user: 'You', message: message, time: time });
            messageInput.value = '';
            loadMessages();
        }
    }
    
    // Event listeners
    sendButton.addEventListener('click', sendMessage);
    messageInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });
    
    // Chat list click
    chatList.addEventListener('click', function(e) {
        if (e.target.tagName === 'LI') {
            currentChat = e.target.textContent;
            loadMessages();
        }
    });
    
    // Initial load
    loadMessages();
});