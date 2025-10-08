<?php
$page_title = "Admin Live Chat Dashboard";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid admin-chat-dashboard">
    <h1 class="mb-4">Live Chat Management</h1>
    <?php display_session_message('error_message'); ?>
    <?php display_session_message('success_message'); ?>

    <div class="row">
        <div class="col-lg-4 col-md-5 mb-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Waiting Chats <span id="adminWaitingChatsCountBadge" class="badge badge-info ml-2">0</span></h5>
                </div>
                <div id="waitingChatsListContainer" class="chat-list-container">
                    <ul id="waitingChatsList" class="list-group list-group-flush">
                        <li class="list-group-item text-muted">Loading waiting chats...</li>
                    </ul>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="card-title mb-0">My Active Chats <span id="adminMyActiveChatsCountBadge" class="badge badge-primary ml-2">0</span></h5>
                </div>
                <div id="adminMyActiveChatsListContainer" class="chat-list-container">
                    <ul id="adminMyActiveChatsList" class="list-group list-group-flush">
                        <li class="list-group-item text-muted">Loading your active chats...</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-8 col-md-7">
            <div id="adminChatInterface" class="chat-modal-like-admin" style="display: none;">
                <div class="chat-modal-header">
                    <h5 id="adminChattingWithTitle">Chat with: <span id="adminCurrentChatUserIdentifier">User</span></h5>
                    <!-- Close button moved to My Active Chats list -->
                </div>
                <div class="chat-modal-body">
                    <div class="chat-log-container" id="adminCurrentChatLog">
                        <!-- Messages will be appended here -->
                    </div>
                    <div class="chat-input-area mt-3">
                        <input type="text" id="adminMessageInputDashboard" class="form-control" placeholder="Type your reply..."/>
                        <button type="button" id="adminSendMessageBtnDashboard" class="btn btn-primary btn-block mt-2">Send Reply</button>
                    </div>
                </div>
            </div>
            <div id="adminNoChatSelectedMessage" class="text-center text-muted mt-5 pt-5" style="display: block;">
                <i class="fas fa-comments fa-3x mb-3"></i>
                <p>Select a chat from "Waiting Chats" or "My Active Chats" to begin.</p>
            </div>
        </div>
    </div>
</div>

<?php
// JavaScript for this page is in main.js, specific logic will be triggered by element IDs
require_once __DIR__ . '/../includes/footer.php';
?>
