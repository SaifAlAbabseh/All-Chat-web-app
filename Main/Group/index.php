<?php
session_start();
if (!(isset($_SESSION) && isset($_SESSION["who"]) && isset($_REQUEST) && isset($_REQUEST["group_id"]))) {
    header("Location:../../");
} else {
    require_once("../../DB.php");
    $group_table_name = "g" . $_REQUEST["group_id"] . "_users";

    try {
        $check_query = "SELECT g.group_name, g.leader_username, gu.user_type FROM all_chat_groups g INNER JOIN $group_table_name gu WHERE BINARY gu.username=? AND g.group_id=?";
        $stmt = mysqli_prepare($conn, $check_query);

        if ($stmt === false) {
            header("Location:../");
            exit();
        }

        $who = $_SESSION["who"];
        $gid = $_REQUEST["group_id"];
        mysqli_stmt_bind_param($stmt, "ss", $who, $gid);

        if (!mysqli_stmt_execute($stmt)) {
            header("Location:../");
            exit();
        }

        $check_result = mysqli_stmt_get_result($stmt);
        if (!mysqli_num_rows($check_result)) {
            header("Location:../");
            exit();
        }
        $_SESSION["isGood" . $_REQUEST["group_id"]] = true;
        $check_result_row = mysqli_fetch_row($check_result);
        $lastmessageindex = 0;
        $tname = "";
    } catch (Exception $e) {
        header("Location:../");
        exit();
    }
}
require_once(dirname(__DIR__, 2) . '/common.php');
require_once(dirname(__DIR__, 2) . '/ws_auth.php');
?>
<!DOCTYPE html>
<html>

<head>
    <link rel="icon" type="image/x-icon" href="../../Extra/images/favicon.ico">
    <title>
        Group Chat
    </title>
    <meta name="viewport" content="width=device-width" />
    <link rel="stylesheet" href="<?= asset('../../Extra/styles/cssFiles/themes.css') ?>" />
    <?php if (isset($_SESSION['pendingAlert'])): ?>
        <script>
            window.pendingAlerts = window.pendingAlerts || [];
            window.pendingAlerts.push(<?= json_encode($_SESSION['pendingAlert']) ?>);
        </script>
        <?php unset($_SESSION['pendingAlert']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['pending_ws_events']) && is_array($_SESSION['pending_ws_events']) && count($_SESSION['pending_ws_events']) > 0): ?>
        <script>
            window.addEventListener('load', function() {
                var pendingEvents = <?php echo json_encode($_SESSION['pending_ws_events']); ?>;
                var attemptSocket = function() {
                    if (window.wsMain && window.wsMain.readyState === WebSocket.OPEN) {
                        pendingEvents.forEach(function(evt) {
                            window.wsMain.send(JSON.stringify(evt));
                        });
                    } else if (window.ws && window.ws.readyState === WebSocket.OPEN) {
                        pendingEvents.forEach(function(evt) {
                            window.ws.send(JSON.stringify(evt));
                        });
                    } else {
                        setTimeout(attemptSocket, 500);
                    }
                };
                attemptSocket();
            });
        </script>
        <?php unset($_SESSION['pending_ws_events']); ?>
    <?php endif; ?>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script>
        const currentTheme = localStorage.getItem('theme') || 'dark';
        if (currentTheme === 'light') {
            document.documentElement.classList.add('light-mode');
            document.addEventListener('DOMContentLoaded', () => {
                document.body.classList.add('light-mode');
            });
        }
    </script>
    <style>
        body,
        html {
            height: 100%;
        }
        /* Modern Confirmation Modal */
        .custom-modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 99999;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .custom-modal.show {
            display: flex;
            opacity: 1;
        }
        .custom-modal-content {
            background: #2B303A;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            transform: scale(0.8);
            transition: transform 0.3s ease;
            min-width: 300px;
            border: 1px solid #3d4554;
        }
        .custom-modal.show .custom-modal-content {
            transform: scale(1);
        }
        .custom-modal-actions {
            display: flex;
            justify-content: space-between;
            gap: 15px;
        }
        .custom-modal-actions button {
            flex: 1;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.2s ease;
        }
        .btn-cancel {
            background: #394240;
            color: #fff;
        }
        .btn-cancel:hover {
            background: #506C7F;
        }
        .btn-confirm {
            background: #F76D57;
            color: #fff;
        }
        .btn-confirm:hover {
            background: #ff523a;
            box-shadow: 0 0 15px rgba(247, 109, 87, 0.4);
        }
        .modern-modal {
            display: none;
            position: fixed !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            background: rgba(43, 48, 58, 0.95) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            border-radius: 15px !important;
            padding: 30px !important;
            width: 90% !important;
            max-width: 400px !important;
            box-shadow: 0 15px 40px rgba(0,0,0,0.6) !important;
            z-index: 10000 !important;
            backdrop-filter: blur(10px) !important;
            color: white !important;
        }
        body.light-mode .modern-modal {
            background: rgba(240, 242, 245, 0.95) !important;
            color: #333 !important;
            border-color: rgba(0,0,0,0.1) !important;
        }
        .modern-modal h2.modal-title {
            color: white;
            font-size: 1.5rem;
            margin: 0 0 20px 0;
            text-align: center;
            border-bottom: 2px solid rgba(255,255,255,0.1);
            padding-bottom: 10px;
        }
        body.light-mode .modern-modal h2.modal-title {
            color: #333;
            border-bottom-color: rgba(0,0,0,0.1);
        }
        .modern-modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            background: transparent;
            border: none;
            color: #F76D57;
            font-size: 1.5rem;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .modern-modal-close:hover {
            transform: scale(1.2);
        }
        .modern-action-btn {
            display: inline-block;
            background: linear-gradient(135deg, #0162AF 0%, #004d8c 100%);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 15px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            margin: 5px;
        }
        .modern-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(1, 98, 175, 0.4);
            color: white;
        }
        .modern-action-btn.danger {
            background: linear-gradient(135deg, #F76D57 0%, #d84b38 100%);
        }
        .modern-action-btn.danger:hover {
            box-shadow: 0 4px 15px rgba(247, 109, 87, 0.4);
        }
        .btn-primary {
            background: linear-gradient(135deg, #F76D57 0%, #d84b38 100%);
            color: white;
            border: none;
            border-radius: 25px;
            padding: 12px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            box-shadow: 0 4px 15px rgba(247, 109, 87, 0.4);
            transform: translateY(-2px);
        }
        .recording-indicator {
            width: 14px;
            height: 14px;
            background-color: #ef4444;
            border-radius: 3px;
            margin: auto;
            animation: glow-pulse 1.5s infinite;
        }
        @keyframes glow-pulse {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); transform: scale(0.95); }
            70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); transform: scale(1); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); transform: scale(0.95); }
        }
        /* Update Group Users styling to fit inside modern modal */
        #group_users_box tr td {
            padding: 8px;
            color: white;
        }
        body.light-mode #group_users_box tr td {
            color: #333;
        }
        #innerData tr td {
            padding: 8px;
            color: white;
        }
        body.light-mode #innerData tr td {
            color: #333;
        }
    </style>
    <script src="<?= asset('../../scripts/commonMethods.js') ?>"></script>
    <script>
        var ws = null;
        var tname = "<?php echo isset($_REQUEST['group_id']) ? 'g' . $_REQUEST['group_id'] : ''; ?>";
        
        function showAddMemberBox() {
            $("#main_box_parent").css({
                "pointer-events": "none",
                "opacity": "0.5",
                "user-select": "none"
            });
            $("#addfriendBox").show();
            var group_id = "<?php echo "" . $_REQUEST["group_id"]; ?>";
            generateURL("getLeaderFriends.php?group_id=" + group_id, 2).then(url => {
                $("#innerData").load(url);
            });
        }

        function showGroupInfoBox() {
            $("#main_box_parent").css({
                "pointer-events": "none",
                "opacity": "0.5",
                "user-select": "none"
            });
            $("#mainDialogBox").show();
            var group_id = "<?php echo "" . $_REQUEST["group_id"]; ?>";
            generateURL("getGroupInfo.php?group_id=" + group_id, 2).then(url => {
                $("#group_users_box").load(url);
            });
        }

        function exitDialog() {
            $("#main_box_parent").css({
                "pointer-events": "initial",
                "opacity": "1",
                "user-select": "auto"
            });
            $("#mainDialogBox").hide();
        }

        function addExitDialog() {
            $("#main_box_parent").css({
                "pointer-events": "initial",
                "opacity": "1",
                "user-select": "auto"
            });
            $("#addfriendBox").hide();
        }

        function showEditGroupPicBox() {
            $("#main_box_parent").css({
                "pointer-events": "none",
                "opacity": "0.5",
                "user-select": "none"
            });
            $("#mainDialogBox").css({
                "pointer-events": "none",
                "opacity": "0.5",
                "user-select": "none"
            });
            $("#groupEditBox").show();
        }

        function editExitDialog() {
            $("#mainDialogBox").css({
                "pointer-events": "initial",
                "opacity": "1",
                "user-select": "auto"
            });
            $("#groupEditBox").hide();
        }

        function showEditBgBox() {
            $("#main_box_parent").css({
                "pointer-events": "none",
                "opacity": "0.5",
                "user-select": "none"
            });
            $("#mainDialogBox").css({
                "pointer-events": "none",
                "opacity": "0.5",
                "user-select": "none"
            });
            $("#groupBgEditBox").show();
        }

        function editBgExitDialog() {
            $("#mainDialogBox").css({
                "pointer-events": "initial",
                "opacity": "1",
                "user-select": "auto"
            });
            $("#groupBgEditBox").hide();
        }

        function openDestroyModal() {
            $("#destroyGroupModal").css("display", "flex");
            setTimeout(() => $("#destroyGroupModal").addClass("show"), 10);
            $("#confirmDestroyBtn").off("click").on("click", function() {
                window.location.href = "Destroy_Group/?group_id=<?php echo $_REQUEST['group_id']; ?>";
            });
        }

        function closeDestroyModal() {
            $("#destroyGroupModal").removeClass("show");
            setTimeout(() => {
                $("#destroyGroupModal").css("display", "none");
            }, 300);
        }
    </script>
</head>

<body>
    <?php

    if ($check_result_row[2] == "leader" || $check_result_row[1] == $_SESSION["who"]) {
        echo
        "
            <div id='groupEditBox' class='modern-modal' style='z-index: 10005 !important;'>
                <button onclick='editExitDialog()' id='exit' style='position:absolute; top:15px; right:20px; background:transparent; border:none; color:var(--text-color); font-size:1.5rem; cursor:pointer; transition: transform 0.2s;'>✖</button>
                <h2 style='margin-bottom: 0.5rem; color: var(--text-color); font-weight: 600;'>Update Picture</h2>
                <p style='color: #F76D57; font-size: 0.9rem; margin-bottom: 1.5rem;'>Must be at most 1MB and type PNG</p>
                <form action='' method='post' enctype='multipart/form-data' style='display:flex; flex-direction:column; gap:1.5rem; align-items:center; width: 100%;'>
                    <div style='width: 100%; border: 2px dashed rgba(255,255,255,0.2); border-radius: 15px; padding: 2rem 1rem; background: rgba(0,0,0,0.1); cursor: pointer; transition: all 0.3s ease;' onmouseover='this.style.borderColor=\"#F76D57\"; this.style.background=\"rgba(247,109,87,0.05)\"' onmouseout='this.style.borderColor=\"rgba(255,255,255,0.2)\"; this.style.background=\"rgba(0,0,0,0.1)\"'>
                        <input type='file' name='pic' id='picField' accept='.png' required style='color: var(--text-color); width: 100%; cursor: pointer;' />
                    </div>
                    <button type='submit' class='btn-primary' name='changePicButton' style='width:100%; padding: 12px; font-size: 1.1rem; border-radius: 25px; border: none; cursor: pointer;'>Upload Picture</button>
                </form>
            </div>
            <div id='groupBgEditBox' class='modern-modal' style='z-index: 10005 !important;'>
                <button onclick='editBgExitDialog()' id='exitBg' style='position:absolute; top:15px; right:20px; background:transparent; border:none; color:var(--text-color); font-size:1.5rem; cursor:pointer; transition: transform 0.2s;'>✖</button>
                <h2 style='margin-bottom: 0.5rem; color: var(--text-color); font-weight: 600;'>Update Background</h2>
                <p style='color: #F76D57; font-size: 0.9rem; margin-bottom: 1.5rem;'>Must be at most 2MB and type PNG</p>
                <form action='' method='post' enctype='multipart/form-data' style='display:flex; flex-direction:column; gap:1.5rem; align-items:center; width: 100%;'>
                    <div style='width: 100%; border: 2px dashed rgba(255,255,255,0.2); border-radius: 15px; padding: 2rem 1rem; background: rgba(0,0,0,0.1); cursor: pointer; transition: all 0.3s ease;' onmouseover='this.style.borderColor=\"#F76D57\"; this.style.background=\"rgba(247,109,87,0.05)\"' onmouseout='this.style.borderColor=\"rgba(255,255,255,0.2)\"; this.style.background=\"rgba(0,0,0,0.1)\"'>
                        <input type='file' name='bgPic' accept='.png' required style='color: var(--text-color); width: 100%; cursor: pointer;' />
                    </div>
                    <button type='submit' class='btn-primary' name='changeBgButton' style='width:100%; padding: 12px; font-size: 1.1rem; border-radius: 25px; border: none; cursor: pointer;'>Upload Background</button>
                </form>
            </div>
            ";
    }

    ?>
    <div class="modern-modal" id="addfriendBox">
        <button onclick="addExitDialog()" class="modern-modal-close">✖</button>
        <h2 class="modal-title">Add Member</h2>
        <div style="width: 100%; max-height: 300px; overflow-y: auto;">
            <div id="innerData">
            </div>
        </div>
    </div>
    
    <div class="modern-modal" id="mainDialogBox">
        <button onclick="exitDialog()" class="modern-modal-close">✖</button>
        <h2 class="modal-title">Group Settings</h2>
        <div style="text-align: center; margin-bottom: 20px;">
            <?php
            $is_original_admin = ($check_result_row[1] == $_SESSION["who"]);
            $is_admin = ($check_result_row[2] == "leader");
            
            if ($is_original_admin) {
                echo "
                <button onclick='openDestroyModal()' class='modern-action-btn danger'>Destroy Group</button>
                <button class='modern-action-btn' onclick='showEditGroupPicBox()'>Edit Picture</button>
                <button class='modern-action-btn' onclick='showEditBgBox()'>Edit Background</button>
                ";
            } else if ($is_admin) {
                echo "
                <button class='modern-action-btn' onclick='showEditGroupPicBox()'>Edit Picture</button>
                <button class='modern-action-btn' onclick='showEditBgBox()'>Edit Background</button>
                <a href='#' onclick='leaveGroup()' class='modern-action-btn danger'>Leave Group</a>
                ";
            } else {
                echo "<a href='#' onclick='leaveGroup()' class='modern-action-btn danger'>Leave Group</a>";
            }
            ?>
        </div>
        <div style="width: 100%; max-height: 250px; overflow-y: auto;">
            <div id="group_users_box">
            </div>
        </div>
    </div>
    <div id="main_box_parent">
        <div class="mobile-back-btn" style="position: absolute; top: 20px; left: 20px; z-index: 1000;">
            <a href="../" class="backButton">🔙 Back</a>
        </div>
        <center>
            <div class="main_chat_box" id="main_chat_box_id">
                <?php
                $bg_path = "../../Extra/styles/images/chat_backgrounds/bg_g" . $_REQUEST["group_id"] . ".png";
                $bg_url = "../View_Background/?tname=g" . $_REQUEST["group_id"] . "&v=" . time();
                $bg_style = file_exists($bg_path) ? "background-image: url('$bg_url'); background-size: cover; background-position: center;" : "";
                ?>
                <div class="main_chat_inner_box" style="<?php echo $bg_style; ?>">
                    <div class="header">
                        <?php
                        echo "<img src='../View_Group_Image/?group_id=" . $_REQUEST["group_id"] . "' width='50px' height='50px' style='border-radius:50%; border:solid 2px #F76D57; box-shadow:0 2px 10px rgba(247,109,87,0.3);'/>";
                        ?>
                        <h2 style="margin:0; font-size:1.5rem;">
                            <?php
                            echo htmlspecialchars($check_result_row[0]);
                            ?>
                        </h2>
                        <a onclick="showGroupInfoBox()" title="Group Info" class="settingsIconClickable" href="#" style="margin-left:auto; display:flex; align-items:center;">
                            <img class="settingsIcon" src="<?= asset('../../Extra/styles/images/settings.png') ?>" alt="settings icon" style="width:30px; height:30px;">
                        </a>
                        <?php
                        if ($check_result_row[2] == "leader" || $check_result_row[1] == $_SESSION["who"]) {
                            echo "<button onclick='showAddMemberBox()' title='Add New Member' id='add_member_button' style='background:#22c55e; color:white; border:none; border-radius:50%; width:35px; height:35px; font-size:1.2rem; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 4px 10px rgba(34,197,94,0.4);'>+</button>";
                        }
                        ?>
                    </div>
                    <div id="chatBox" style="position: relative;">
                        <div id="scrollDownBtn" style="display: none; position: absolute; bottom: 85px; right: 20px; background-color: rgba(247, 109, 87, 0.9); color: white; width: 40px; height: 40px; border-radius: 50%; text-align: center; line-height: 40px; cursor: pointer; box-shadow: 0 4px 10px rgba(0,0,0,0.3); z-index: 100; font-size: 1.5rem; transition: all 0.3s ease; user-select: none;">↓</div>
                        <div id="messages" class="at-top" onscroll="showBlurOnTop()">
                            <div class="blur-top"></div>
                            <div id="msg">
                                <?php
                                try {
                                    $group_table_id = "g" . $_REQUEST["group_id"];
                                    
                                    $countQuery = "SELECT COUNT(*) FROM `" . $group_table_id . "`";
                                    $countResult = mysqli_query($conn, $countQuery);
                                    $totalMessages = 0;
                                    if ($countResult) {
                                        $countRow = mysqli_fetch_row($countResult);
                                        $totalMessages = (int)$countRow[0];
                                    }
                                    $hasMoreMessages = $totalMessages > 20 ? 'true' : 'false';

                                    $query = "SELECT * FROM (SELECT * FROM `" . $group_table_id . "` ORDER BY CAST(pos AS UNSIGNED) DESC LIMIT 20) sub ORDER BY CAST(pos AS UNSIGNED) ASC";
                                    $stmt = mysqli_prepare($conn, $query);
                                    mysqli_stmt_execute($stmt);
                                    $result = mysqli_stmt_get_result($stmt);
                                    if (mysqli_num_rows($result)) {
                                        while ($row = mysqli_fetch_row($result)) {
                                            $from = "" . $row[0];
                                            $messageitself = "" . $row[1];
                                            $lastmessageindex++;
                                            $date = "" . $row[3];
                                            $you = $_SESSION["who"];
                                            $is_edited = isset($row[5]) ? $row[5] : 0;
                                ?>

                                            <?php 
                                            $decodedMessage = urldecode($messageitself);
                                            $isMentioned = preg_match('/(?<!\w)@' . preg_quote($you, '/') . '\b/', $decodedMessage);
                                            ?>
                                            <div class='message-container-outer <?php echo ($from == $you) ? "right-message-outer right-outer" : "left-message-outer left-outer"; ?>' id='msg-pos-<?php echo $row[2]; ?>' style='display: flex; align-items: flex-end; margin-bottom: 10px;'>
                                                <?php if ($from != $you): ?>
                                                    <img src="../View_Image/?u=<?php echo urlencode($from); ?>" class="message-profile-pic" alt="Profile" style="width: 30px; height: 30px; border-radius: 50%; margin: 0 10px; object-fit: cover; flex-shrink: 0;" />
                                                <?php endif; ?>
                                                <div class='message-container <?php echo ($from == $you) ? "right-message" : "left-message"; ?><?php echo $isMentioned ? " mentioned-message" : ""; ?>' title='<?php echo $date; ?>'>
                                                    <div class='message-header'>
                                                        <div class='message-from'>
                                                            <?php echo ($from == $you) ? "YOU" : "From: " . $from; ?>
                                                        </div>
                                                        <div class="message-actions">
                                                            <div class="reaction-picker">
                                                                <span class="action-icon" onclick="toggleReaction('<?php echo $row[2]; ?>', '❤️')">❤️</span>
                                                                <span class="action-icon" onclick="toggleReaction('<?php echo $row[2]; ?>', '😂')">😂</span>
                                                                <span class="action-icon" onclick="toggleReaction('<?php echo $row[2]; ?>', '😭')">😭</span>
                                                                <span class="action-icon" onclick="toggleReaction('<?php echo $row[2]; ?>', '😡')">😡</span>
                                                                <span class="action-icon" onclick="toggleReaction('<?php echo $row[2]; ?>', '👍')">👍</span>
                                                            </div>
                                                            <?php if ($from == $you) { ?>
                                                            <div class="edit-delete-picker" style="display: flex; gap: 2px;">
                                                                <span class="action-icon" onclick="editGroupMessage('<?php echo $row[2]; ?>')" title="Edit">✏️</span>
                                                                <span class="action-icon" onclick="deleteGroupMessage('<?php echo $row[2]; ?>')" title="Delete">🗑️</span>
                                                            </div>
                                                            <?php } ?>
                                                        </div>
                                                    </div>
                                                    <div class='message-text' id='msg-text-<?php echo $row[2]; ?>' data-raw='<?php echo htmlspecialchars(urldecode($messageitself), ENT_QUOTES); ?>'>
                                                        <?php echo nl2br(formatMessage((urldecode($messageitself)))); ?>
                                                        <?php if ($is_edited) echo " <span style='font-size:0.7em;opacity:0.7;'>(edited)</span>"; ?>
                                                    </div>
                                                    <div class="reactions-bar" id="reactions-<?php echo $row[2]; ?>">
                                                        <?php
                                                            $reactionsJson = isset($row[4]) ? $row[4] : null;
                                                            if ($reactionsJson) {
                                                                $reactionsObj = json_decode($reactionsJson, true);
                                                                if ($reactionsObj) {
                                                                    foreach ($reactionsObj as $emoji => $users) {
                                                                        $count = count($users);
                                                                        $userList = htmlspecialchars(implode(", ", $users));
                                                                        echo "<span class='reaction-badge' title='{$userList}' onclick='toggleReaction(\"{$row[2]}\", \"{$emoji}\")'>{$emoji} {$count}</span>";
                                                                    }
                                                                }
                                                            }
                                                        ?>
                                                    </div>
                                                </div>
                                                <div class="msg-hover-actions" onclick="replyToMessage('<?php echo $row[2]; ?>', '<?php echo htmlspecialchars($from, ENT_QUOTES); ?>')" title="Reply">
                                                    <span style="font-size: 1.2em; line-height: 1;">&#x21A9;&#xFE0F;</span>
                                                </div>
                                            </div>
                                <?php
                                        }
                                        echo "
                                                    <script>
                                                    setTimeout(() => {
                                                        var box=document.getElementById('messages');
                                                        if (box) box.scrollTop=box.scrollHeight;
                                                    }, 100);
                                                    window.addEventListener('load', () => {
                                                        var box=document.getElementById('messages');
                                                        if (box) box.scrollTop=box.scrollHeight;
                                                    });
                                                    </script>";
                                    }
                                } catch (Exception $e) {
                                    echo "<script>window.location.href = '../';</script>";
                                    exit();
                                }
                                ?>
                            </div>
                        </div>
                        <div class="message-fields">
                            <div id="replyingToBlock">
                                <button id="cancelReplyButton" type="button" onclick="cancelReply()">✖</button>
                                <div id="replyingToName" style="color: #F76D57; font-weight: bold; font-size: 0.9em; margin-bottom: 4px;"></div>
                                <div id="replyingToText" style="font-size: 0.85em; opacity: 0.8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 90%;"></div>
                            </div>
                            <div class="input-wrapper" id="standardInputs" style="position: relative;">
                                <div id="mention-dropdown" class="mention-dropdown"></div>
                                <textarea name="messageField" id="messageField" placeholder="Type a message..."></textarea>

                                <div class="input-actions">
                                    <button class="icon-btn" id="emojiButton" type="button">😊</button>
                                    <button class="icon-btn" id="attachButton" type="button">📎</button>
                                    <button class="icon-btn" id="micButton" type="button" title="Record Voice Note">🎤</button>
                                    <input type="file" id="chatFileInput" multiple style="display:none;" />
                                </div>
                            </div>
                            <button class="send-btn" name="sendButton" id="sendButton">
                                ➤
                            </button>
                            <div class="recording-ui" id="recordingUI" style="display:none;">
                                <div class="recording-timer-container">
                                    <div class="recording-indicator" id="recordingIndicator"></div>
                                    <span id="recordingTimer">0:00</span>
                                </div>
                                <div class="recording-actions">
                                    <button class="icon-btn action-cancel" id="cancelRecordButton" type="button" title="Cancel">🗑️</button>
                                    <button class="icon-btn action-pause" id="pauseRecordButton" type="button" title="Pause/Resume">⏸️</button>
                                    <button class="icon-btn action-send" id="sendRecordButton" type="button" title="Send">➤</button>
                                </div>
                            </div>
                        </div>
                        <h2 id="ErrorField" style="color:red"></h2>
                    </div>
                </div>
                
                <div id="emojiPickerContainer" style="display: none; position: absolute; bottom: 80px; right: 20px; z-index: 1000; box-shadow: 0 10px 30px rgba(0,0,0,0.5); border-radius: 10px;">
                    <emoji-picker class="dark"></emoji-picker>
                </div>
        </center>
    </div>
    <script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1/index.js"></script>
    <script>
        function escapeHtml(unsafe) {
            return (unsafe || "").toString()
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        $(document).ready(function() {
            var oldpos = "<?php echo "" . $lastmessageindex; ?>";
            var you = "<?php echo "" . $_SESSION["who"]; ?>";
            var group_id = "<?php echo "" . $_REQUEST["group_id"]; ?>";
            
            var hasMoreMessages = <?php echo isset($hasMoreMessages) ? $hasMoreMessages : 'false'; ?>;
            var isFetchingMessages = false;
            
            const scrollBtn = document.getElementById("scrollDownBtn");
            if (scrollBtn) {
                scrollBtn.addEventListener("click", function() {
                    const box = document.getElementById("messages");
                    if (box) {
                        box.scrollTo({
                            top: box.scrollHeight,
                            behavior: "smooth"
                        });
                    }
                });
            }
            
            $("#messages").on("scroll", async function() {
                const isAtBottom = this.scrollHeight - this.scrollTop - this.clientHeight <= 100;
                if (isAtBottom) {
                    const indicator = document.getElementById("newMsgIndicator");
                    if (indicator) indicator.style.display = "none";
                    if (scrollBtn) scrollBtn.style.display = "none";
                } else {
                    if (scrollBtn && !isFetchingMessages) scrollBtn.style.display = "block";
                }

                if (this.scrollTop === 0 && hasMoreMessages && !isFetchingMessages) {
                    isFetchingMessages = true;
                    
                    var firstMsg = document.querySelector(".message-container-outer");
                    if (!firstMsg) {
                        isFetchingMessages = false;
                        return;
                    }
                    var beforePos = firstMsg.id.replace("msg-pos-", "");
                    
                    try {
                        const formData = new FormData();
                        formData.append('tname', tname);
                        formData.append('before_pos', beforePos);
                        formData.append('limit', 20);
                        
                        const response = await fetch('../../api/loadMessages.php', {
                            method: 'POST',
                            body: formData
                        });
                        
                        const result = await response.json();
                        if (result.success && result.messages && result.messages.length > 0) {
                            const msgContainer = document.getElementById("msg");
                            const oldScrollHeight = this.scrollHeight;
                            
                            let htmlToPrepend = "";
                            result.messages.forEach(res => {
                                let isMe = (res.from == you);
                                let isMentioned = false;
                                if (res.rawMessage) {
                                    const mentionRegex = new RegExp(`(?<!\\w)@${you}\\b`);
                                    isMentioned = mentionRegex.test(res.rawMessage);
                                }

                                let reactionsHtml = "";
                                if (res.reactions) {
                                    for (const emoji in res.reactions) {
                                        const users = res.reactions[emoji];
                                        const count = users.length;
                                        const userList = escapeHtml(users.join(", "));
                                        reactionsHtml += `<span class='reaction-badge' title='${userList}' onclick='toggleReaction("${res.pos}", "${emoji}")'>${emoji} ${count}</span>`;
                                    }
                                }
                                
                                htmlToPrepend += `
                                    <div class='message-container-outer ${isMe ? "right-message-outer right-outer" : "left-message-outer left-outer"}' id='msg-pos-${res.pos}' style='display: flex; align-items: flex-end; margin-bottom: 10px;' data-raw='${escapeHtml(res.rawMessage)}'>
                                        ${!isMe ? '<img src="../View_Image/?u=' + encodeURIComponent(res.from) + '" class="message-profile-pic" alt="Profile" style="width: 30px; height: 30px; border-radius: 50%; margin: 0 10px; object-fit: cover; flex-shrink: 0;" />' : ''}
                                        <div class='message-container ${isMe ? "right-message" : "left-message"} ${isMentioned ? "mentioned-message" : ""}' title='${res.date}'>
                                            <div class='message-header'>
                                                <div class='message-from'>
                                                    ${isMe ? "YOU" : "From: " + escapeHtml(res.from)}
                                                </div>
                                                <div class="message-actions">
                                                    <div class="reaction-picker">
                                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '❤️')">❤️</span>
                                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '😂')">😂</span>
                                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '😭')">😭</span>
                                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '😡')">😡</span>
                                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '👍')">👍</span>
                                                    </div>
                                                    ${isMe ? `
                                                    <div class="edit-delete-picker" style="display: flex; gap: 2px;">
                                                        <span class="action-icon" onclick="editGroupMessage('${res.pos}')" title="Edit">✏️</span>
                                                        <span class="action-icon" onclick="deleteGroupMessage('${res.pos}')" title="Delete">🗑️</span>
                                                    </div>
                                                    ` : ''}
                                                </div>
                                            </div>
                                            <div class='message-text' id='msg-text-${res.pos}' data-raw='${escapeHtml(res.rawMessage)}'>
                                                ${res.message}${res.is_edited == 1 ? " <span style='font-size:0.7em;opacity:0.7;'>(edited)</span>" : ""}
                                            </div>
                                            <div class="reactions-bar" id="reactions-${res.pos}">
                                                ${reactionsHtml}
                                            </div>
                                        </div>
                                        <div class="msg-hover-actions" onclick="replyToMessage('${res.pos}', '${escapeHtml(res.from)}')" title="Reply">
                                            <span style="font-size: 1.2em; line-height: 1;">&#x21A9;&#xFE0F;</span>
                                        </div>
                                    </div>
                                `;
                            });
                            
                            msgContainer.insertAdjacentHTML('afterbegin', htmlToPrepend);
                            
                            requestAnimationFrame(() => {
                                this.scrollTop = this.scrollHeight - oldScrollHeight;
                            });
                            
                            if (result.messages.length < 20) {
                                hasMoreMessages = false;
                            }
                        } else {
                            hasMoreMessages = false;
                        }
                    } catch (e) {
                        console.error(e);
                    }
                    
                    isFetchingMessages = false;
                }
            });

            var wsToken = "<?php echo isset($_SESSION['ws_token']) ? $_SESSION['ws_token'] : ''; ?>";
            var protocol = window.location.protocol === 'https:' ? 'wss://' : 'ws://';
            var wsHost = "<?php echo getVarFromEnv('WS_URL') ?: (isset($_SERVER['HTTP_HOST']) ? explode(':', $_SERVER['HTTP_HOST'])[0] . ':'.getVarFromEnv('WS_PORT') : 'localhost:'.getVarFromEnv('WS_PORT')); ?>";
            var wsUrl = protocol + wsHost + '?token=' + encodeURIComponent(wsToken);
            ws = new WebSocket(wsUrl);

            startLoading('main_chat_box_id', {
                label: 'Connecting...',
                duration: 0,
                immediateHide: true,
                immediateShow: true,
                returnFadeDuration: 300,
                socket: ws,
                connectingLabel: 'Connecting...'
            });

            ws.onmessage = function(event) {
                var res = JSON.parse(event.data);
                if (res.type === 'group' && res.tname === tname) {
                    let msg = document.getElementById("msg");
                    checkChatIfEmpty(msg);
                    var pos = res.pos;
                    var messageDate = res.date;
                    var mess = res.message;
                    var lastwho = res.lastwho;

                    let isMe = (res.lastwho == you);
                    let isMentioned = false;
                    if (res.rawMessage) {
                        const mentionRegex = new RegExp(`(?<!\\w)@${you}\\b`);
                        isMentioned = mentionRegex.test(res.rawMessage);
                    }
                    const messageElement = document.createElement("div");
                    messageElement.classList.add("message-container-outer", isMe ? "right-outer" : "left-outer");
                    if (isMe) {
                        messageElement.classList.add("right-message-outer");
                    } else {
                        messageElement.classList.add("left-message-outer");
                    }
                    messageElement.style.display = "flex";
                    messageElement.style.alignItems = "flex-end";
                    messageElement.style.marginBottom = "10px";
                    messageElement.id = "msg-pos-" + res.pos;
                    messageElement.innerHTML = `
                        ${!isMe ? '<img src="../View_Image/?u=' + encodeURIComponent(res.lastwho) + '" class="message-profile-pic" alt="Profile" style="width: 30px; height: 30px; border-radius: 50%; margin: 0 10px; object-fit: cover; flex-shrink: 0;" />' : ''}
                        <div class='message-container ${isMe ? "right-message" : "left-message"} ${isMentioned ? "mentioned-message" : ""}' title='${res.date}'>
                            <div class='message-header'>
                                <div class='message-from'>
                                    ${isMe ? "YOU" : "From: " + escapeHtml(res.lastwho)}
                                </div>
                                <div class="message-actions">
                                    <div class="reaction-picker">
                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '❤️')">❤️</span>
                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '😂')">😂</span>
                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '😭')">😭</span>
                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '😡')">😡</span>
                                        <span class="action-icon" onclick="toggleReaction('${res.pos}', '👍')">👍</span>
                                    </div>
                                    ${isMe ? `
                                    <div class="edit-delete-picker" style="display: flex; gap: 2px;">
                                        <span class="action-icon" onclick="editGroupMessage('${res.pos}')" title="Edit">✏️</span>
                                        <span class="action-icon" onclick="deleteGroupMessage('${res.pos}')" title="Delete">🗑️</span>
                                    </div>
                                    ` : ''}
                                </div>
                            </div>
                            <div class='message-text' id='msg-text-${res.pos}' data-raw='${escapeHtml(res.rawMessage)}'>
                                ${res.message}
                            </div>
                            <div class="reactions-bar" id="reactions-${res.pos}"></div>
                        </div>
                        <div class="msg-hover-actions" onclick="replyToMessage('${res.pos}', '${escapeHtml(res.lastwho)}')" title="Reply">
                            <span style="font-size: 1.2em; line-height: 1;">&#x21A9;&#xFE0F;</span>
                        </div>
                    `;
                    const box = document.getElementById("messages");
                    const isScrolledUp = box.scrollHeight - box.scrollTop - box.clientHeight > 100;
                    
                    msg.appendChild(messageElement);
                    
                    if (isScrolledUp && !isMe) {
                        let indicator = document.getElementById("newMsgIndicator");
                        if (!indicator) {
                            indicator = document.createElement("div");
                            indicator.id = "newMsgIndicator";
                            indicator.innerHTML = "New message ↓";
                            indicator.style.cssText = "position: absolute; bottom: 85px; left: 50%; transform: translateX(-50%); background-color: #F76D57; color: #fff; padding: 8px 16px; border-radius: 20px; cursor: pointer; box-shadow: 0 4px 10px rgba(0,0,0,0.3); z-index: 100; font-weight: bold; transition: all 0.3s ease; font-size: 0.9rem;";
                            indicator.onclick = function() {
                                box.scrollTop = box.scrollHeight;
                                indicator.style.display = "none";
                            };
                            document.getElementById("chatBox").appendChild(indicator);
                        } else {
                            indicator.style.display = "block";
                        }
                    } else {
                        setTimeout(() => {
                            box.scrollTop = box.scrollHeight;
                        }, 50);
                        const indicator = document.getElementById("newMsgIndicator");
                        if (indicator) indicator.style.display = "none";
                    }
                    
                    oldpos = pos;
                } else if (res.type === 'reaction_updated' && res.tname === tname) {
                    var reactBar = document.getElementById("reactions-" + res.pos);
                    if (reactBar) {
                        reactBar.innerHTML = "";
                        for (const emoji in res.reactions) {
                            const users = res.reactions[emoji];
                            const count = users.length;
                            const userList = escapeHtml(users.join(", "));
                            reactBar.innerHTML += `<span class='reaction-badge' title='${userList}' onclick='toggleReaction("${res.pos}", "${emoji}")'>${emoji} ${count}</span>`;
                        }
                    }
                } else if (res.type === 'message_deleted' && res.tname === tname) {
                    var el = document.getElementById("msg-pos-" + res.pos);
                    if (el) el.remove();
                    checkChatIfEmpty(document.getElementById("msg"));
                } else if (res.type === 'message_edited' && res.tname === tname) {
                    var textEl = document.getElementById("msg-text-" + res.pos);
                    if (textEl) {
                        textEl.innerHTML = res.message + " <span style='font-size:0.7em;opacity:0.7;'>(edited)</span>";
                        textEl.setAttribute("data-raw", res.rawMessage);
                        textEl.removeAttribute("data-editing");
                        textEl.removeAttribute("data-orig-html");
                    }
                } else if (res.type === 'group_destroyed' && res.tname === tname) {
                    window.customAlert("This group has been destroyed by the admin.");
                    window.location.href = "../";
                } else if (res.type === 'user_kicked' && res.tname === tname) {
                    window.customAlert("You have been kicked from this group.");
                    window.location.href = "../";
                } else if (res.type === 'user_promoted' && res.tname === tname) {
                    window.location.reload();
                } else if (res.type === 'user_demoted' && res.tname === tname) {
                    window.location.reload();
                }
            };

            window.editGroupMessage = function(pos) {
                const textEl = document.getElementById("msg-text-" + pos);
                if (!textEl) return;
                if (textEl.getAttribute("data-editing") === "true") return;
                textEl.setAttribute("data-editing", "true");
                
                let rawText = textEl.getAttribute("data-raw") || "";
                
                const fileRegex = /\[FILE:\s*(.+?):\s*(.+?)\]/g;
                const fileTags = [];
                let match;
                while ((match = fileRegex.exec(rawText)) !== null) {
                    fileTags.push(match[0]);
                }
                
                rawText = rawText.replace(fileRegex, "");

                const replyRegex = /\[REPLY:(.*?)\]([\s\S]*?)\[\/REPLY\]/g;
                let replyMatch = replyRegex.exec(rawText);
                if (replyMatch) {
                    textEl.setAttribute("data-reply", replyMatch[0]);
                    rawText = rawText.replace(replyRegex, "");
                }
                
                rawText = rawText.trim();
                
                if (fileTags.length > 0) {
                    textEl.setAttribute("data-files", fileTags.join("\n"));
                }
                
                const originalHTML = textEl.innerHTML;
                textEl.setAttribute("data-orig-html", originalHTML);
                
                const html = `
                    <textarea id="edit-box-${pos}" class="edit-textarea">${rawText}</textarea>
                    <div class="edit-actions">
                        <button onclick="cancelEditGroup('${pos}')" class="btn-cancel-edit">Cancel</button>
                        <button onclick="saveEditGroup('${pos}')" class="btn-save-edit">Save</button>
                    </div>
                `;
                textEl.innerHTML = html;
            };

            window.cancelEditGroup = function(pos) {
                const textEl = document.getElementById("msg-text-" + pos);
                if (!textEl) return;
                textEl.innerHTML = textEl.getAttribute("data-orig-html");
                textEl.removeAttribute("data-editing");
                textEl.removeAttribute("data-files");
                textEl.removeAttribute("data-reply");
            };

            let replyingToUsername = null;
            let replyingToText = null;

            window.replyToMessage = function(pos, username) {
                replyingToUsername = username;
                const textEl = document.getElementById("msg-text-" + pos);
                if (!textEl) return;
                let rawText = textEl.getAttribute("data-raw") || "";
                
                let hasFiles = /\[FILE:/.test(rawText);
                rawText = rawText.replace(/\[FILE:\s*(.+?):\s*(.+?)\]/g, "");
                rawText = rawText.replace(/\[REPLY:.*?\].*?\[\/REPLY\]/gs, "").trim();
                
                if (rawText === "" && hasFiles) {
                    rawText = "[Attachment]";
                }
                
                replyingToText = rawText;
                
                document.getElementById("replyingToBlock").style.display = "block";
                document.getElementById("replyingToName").innerText = username;
                document.getElementById("replyingToText").innerText = rawText.substring(0, 100) + (rawText.length > 100 ? "..." : "");
                document.getElementById("messageField").focus();
            };

            window.cancelReply = function() {
                replyingToUsername = null;
                replyingToText = null;
                document.getElementById("replyingToBlock").style.display = "none";
            };

            // Emoji Picker Logic
            const emojiButton = document.getElementById('emojiButton');
            const emojiPickerContainer = document.getElementById('emojiPickerContainer');
            const picker = document.querySelector('emoji-picker');
            const messageField = document.getElementById('messageField');

            // Sync picker theme with the current theme
            if (currentTheme === 'light') {
                picker.classList.remove('dark');
                picker.classList.add('light');
            } else {
                picker.classList.remove('light');
                picker.classList.add('dark');
            }

            emojiButton.addEventListener('click', () => {
                if (emojiPickerContainer.style.display === 'none') {
                    emojiPickerContainer.style.display = 'block';
                } else {
                    emojiPickerContainer.style.display = 'none';
                }
            });

            picker.addEventListener('emoji-click', event => {
                messageField.value += event.detail.unicode;
                messageField.focus();
            });

            // Hide picker if clicking outside
            document.addEventListener('click', event => {
                if (!emojiPickerContainer.contains(event.target) && !emojiButton.contains(event.target)) {
                    emojiPickerContainer.style.display = 'none';
                }
            });

            window.saveEditGroup = function(pos) {
                const textEl = document.getElementById("msg-text-" + pos);
                if (!textEl) return;
                const box = document.getElementById("edit-box-" + pos);
                if (!box) return;
                let newText = box.value.trim();
                
                const fileTags = textEl.getAttribute("data-files");
                if (fileTags) {
                    newText = newText ? (newText + "\n" + fileTags) : fileTags;
                }
                
                const replyPrefix = textEl.getAttribute("data-reply");
                if (replyPrefix) {
                    newText = replyPrefix + "\n" + newText;
                }
                
                if (newText === "") {
                    window.customAlert("Message cannot be empty.");
                    return;
                }
                
                ws.send(JSON.stringify({
                    type: 'edit_group_message',
                    tname: tname,
                    pos: pos,
                    new_message: encodeURIComponent(newText)
                }));
            };

            window.toggleReaction = function(pos, emoji) {
                if (ws && ws.readyState === WebSocket.OPEN) {
                    ws.send(JSON.stringify({
                        type: 'toggle_reaction',
                        tname: tname,
                        pos: pos,
                        reaction: emoji,
                        isGroup: true
                    }));
                }
            };

            let pendingDeletePos = null;

            window.deleteGroupMessage = function(pos) {
                pendingDeletePos = pos;
                $("#deleteMessageModal").css("display", "flex");
                setTimeout(() => $("#deleteMessageModal").addClass("show"), 10);
            };

            window.closeDeleteMessageModal = function() {
                $("#deleteMessageModal").removeClass("show");
                setTimeout(() => {
                    $("#deleteMessageModal").css("display", "none");
                    pendingDeletePos = null;
                }, 300);
            };

            window.confirmDeleteMessage = function() {
                if (pendingDeletePos !== null) {
                    ws.send(JSON.stringify({
                        type: 'delete_group_message',
                        tname: tname,
                        pos: pendingDeletePos
                    }));
                    closeDeleteMessageModal();
                }
            };

            let pendingKickMember = null;
            window.kickUser = function(memberToKick) {
                pendingKickMember = memberToKick;
                document.getElementById('kickMemberName').innerText = memberToKick;
                $("#kickMemberModal").css("display", "flex");
                setTimeout(() => $("#kickMemberModal").addClass("show"), 10);
            };

            window.closeKickMemberModal = function() {
                $("#kickMemberModal").removeClass("show");
                setTimeout(() => {
                    $("#kickMemberModal").css("display", "none");
                    pendingKickMember = null;
                }, 300);
            };

            window.confirmKickMember = function() {
                if (pendingKickMember) {
                    window.location.href = "../../kickMember.php?group_id=<?php echo $_REQUEST['group_id'] ?? ''; ?>&member=" + encodeURIComponent(pendingKickMember);
                }
            };

            let pendingPromoteMember = null;
            window.promoteMember = function(memberToPromote) {
                pendingPromoteMember = memberToPromote;
                document.getElementById('promoteMemberName').innerText = memberToPromote;
                $("#promoteMemberModal").css("display", "flex");
                setTimeout(() => $("#promoteMemberModal").addClass("show"), 10);
            };

            window.closePromoteMemberModal = function() {
                $("#promoteMemberModal").removeClass("show");
                setTimeout(() => {
                    $("#promoteMemberModal").css("display", "none");
                    pendingPromoteMember = null;
                }, 300);
            };

            window.confirmPromoteMember = function() {
                if (pendingPromoteMember) {
                    if (ws && ws.readyState === WebSocket.OPEN) {
                        ws.send(JSON.stringify({
                            type: 'promote_user',
                            tname: tname,
                            target: pendingPromoteMember
                        }));
                    }
                    closePromoteMemberModal();
                }
            };

            let pendingDemoteMember = null;
            window.demoteMember = function(memberToDemote) {
                pendingDemoteMember = memberToDemote;
                document.getElementById('demoteMemberName').innerText = memberToDemote;
                $("#demoteMemberModal").css("display", "flex");
                setTimeout(() => $("#demoteMemberModal").addClass("show"), 10);
            };

            window.closeDemoteMemberModal = function() {
                $("#demoteMemberModal").removeClass("show");
                setTimeout(() => {
                    $("#demoteMemberModal").css("display", "none");
                    pendingDemoteMember = null;
                }, 300);
            };

            window.confirmDemoteMember = function() {
                if (pendingDemoteMember) {
                    if (ws && ws.readyState === WebSocket.OPEN) {
                        ws.send(JSON.stringify({
                            type: 'demote_user',
                            tname: tname,
                            target: pendingDemoteMember
                        }));
                    }
                    closeDemoteMemberModal();
                }
            };

            window.leaveGroup = function() {
                $("#leaveGroupModal").css("display", "flex");
                setTimeout(() => $("#leaveGroupModal").addClass("show"), 10);
            };

            window.closeLeaveGroupModal = function() {
                $("#leaveGroupModal").removeClass("show");
                setTimeout(() => {
                    $("#leaveGroupModal").css("display", "none");
                }, 300);
            };

            window.confirmLeaveGroup = function() {
                window.location.href = "Leave_Group/?group_id=<?php echo $_REQUEST['group_id'] ?? ''; ?>";
            };

            let pendingAddMember = null;
            window.addMemberToGroup = function(memberToAdd) {
                pendingAddMember = memberToAdd;
                document.getElementById('addMemberName').innerText = memberToAdd;
                $("#addMemberModal").css("display", "flex");
                setTimeout(() => $("#addMemberModal").addClass("show"), 10);
            };

            window.closeAddMemberModal = function() {
                $("#addMemberModal").removeClass("show");
                setTimeout(() => {
                    $("#addMemberModal").css("display", "none");
                    pendingAddMember = null;
                }, 300);
            };

            window.confirmAddMember = function() {
                if (pendingAddMember) {
                    window.location.href = "../../addMemberToGroup.php?group_id=<?php echo $_REQUEST['group_id'] ?? ''; ?>&user=" + encodeURIComponent(pendingAddMember);
                }
            };

            ws.onerror = function() {
                document.getElementById("ErrorField").innerHTML = "WebSocket Connection Error. Please ensure the server is running.";
            };

            // File Attachment Logic
            let pendingFiles = [];
            const attachButton = document.getElementById('attachButton');
            const chatFileInput = document.getElementById('chatFileInput');

            attachButton.addEventListener('click', () => {
                chatFileInput.click();
            });

            chatFileInput.addEventListener('change', () => {
                const files = Array.from(chatFileInput.files);
                if (files.length === 0) {
                    pendingFiles = [];
                    attachButton.innerHTML = "📎";
                    attachButton.style.color = "";
                    return;
                }
                pendingFiles = files;
                attachButton.innerHTML = `📎 (${files.length})`;
                attachButton.style.color = "#22c55e"; // Green to indicate attached
            });

            // Mention Logic
            let groupMembers = [];
            let isMentioning = false;
            let mentionQuery = '';
            let mentionStartIndex = -1;
            const mentionDropdown = document.getElementById('mention-dropdown');

            // Fetch group members once
            fetch(`../../getGroupMembersJSON.php?group_id=${group_id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.members) {
                        groupMembers = data.members;
                    }
                });

            messageField.addEventListener('input', function(e) {
                const val = messageField.value;
                const cursorPos = messageField.selectionStart;

                // Find the last '@' before the cursor
                const textBeforeCursor = val.substring(0, cursorPos);
                const lastAtPos = textBeforeCursor.lastIndexOf('@');

                if (lastAtPos !== -1) {
                    // Check if '@' is at the start or preceded by a space
                    if (lastAtPos === 0 || textBeforeCursor[lastAtPos - 1] === ' ' || textBeforeCursor[lastAtPos - 1] === '\n') {
                        // Check if there's no space after '@' up to the cursor
                        const queryPart = textBeforeCursor.substring(lastAtPos + 1);
                        if (!queryPart.includes(' ') && !queryPart.includes('\n')) {
                            isMentioning = true;
                            mentionStartIndex = lastAtPos;
                            mentionQuery = queryPart.toLowerCase();
                            showMentionDropdown();
                            return;
                        }
                    }
                }
                
                isMentioning = false;
                mentionDropdown.style.display = 'none';
            });

            function showMentionDropdown() {
                mentionDropdown.innerHTML = '';
                const filtered = groupMembers.filter(m => m.toLowerCase().includes(mentionQuery) && m !== "<?php echo $_SESSION['who']; ?>");
                
                if (filtered.length === 0) {
                    mentionDropdown.style.display = 'none';
                    return;
                }

                filtered.forEach(member => {
                    const div = document.createElement('div');
                    div.className = 'mention-dropdown-item';
                    div.innerText = member;
                    div.onclick = function() {
                        const val = messageField.value;
                        const before = val.substring(0, mentionStartIndex);
                        const after = val.substring(messageField.selectionStart);
                        messageField.value = before + '@' + member + ' ' + after;
                        mentionDropdown.style.display = 'none';
                        isMentioning = false;
                        messageField.focus();
                    };
                    mentionDropdown.appendChild(div);
                });

                mentionDropdown.style.display = 'flex';
            }

            // Voice Record Logic
            const micButton = document.getElementById('micButton');
            const recordingUI = document.getElementById('recordingUI');
            const standardInputs = document.getElementById('standardInputs');
            const mainSendButton = document.getElementById('sendButton');
            const recordingTimer = document.getElementById('recordingTimer');
            const recordingIndicator = document.getElementById('recordingIndicator');
            const cancelRecordButton = document.getElementById('cancelRecordButton');
            const pauseRecordButton = document.getElementById('pauseRecordButton');
            const sendRecordButton = document.getElementById('sendRecordButton');
            
            let mediaRecorder = null;
            let audioChunks = [];
            let isRecording = false;
            let isPaused = false;
            let timerInterval = null;
            let recordSeconds = 0;
            let isCancelled = false;

            function updateTimerDisplay() {
                const mins = Math.floor(recordSeconds / 60);
                const secs = recordSeconds % 60;
                recordingTimer.innerText = mins + ":" + (secs < 10 ? "0" : "") + secs;
            }

            function stopRecordingUI() {
                clearInterval(timerInterval);
                recordingUI.style.display = "none";
                standardInputs.style.display = "flex";
                mainSendButton.style.display = "flex";
                isRecording = false;
                isPaused = false;
                pauseRecordButton.innerHTML = "⏸️";
                recordingIndicator.style.animation = "glow-pulse 1.5s infinite";
                recordingIndicator.style.opacity = "1";
            }

            micButton.addEventListener('click', async () => {
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    mediaRecorder = new MediaRecorder(stream);
                    audioChunks = [];
                    recordSeconds = 0;
                    isCancelled = false;
                    updateTimerDisplay();
                    
                    mediaRecorder.addEventListener('dataavailable', event => {
                        audioChunks.push(event.data);
                    });
                    
                    mediaRecorder.addEventListener('stop', () => {
                        // If stopped naturally (for sending)
                        if (audioChunks.length > 0 && !isCancelled) {
                            const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                            const file = new File([audioBlob], 'Voice_Record.weba', { type: 'audio/webm' });
                            
                            // Auto-send immediately
                            pendingFiles.push(file);
                            $("#sendButton").click();
                        }
                    });
                    
                    mediaRecorder.start();
                    isRecording = true;
                    isPaused = false;
                    
                    // Show UI
                    standardInputs.style.display = "none";
                    mainSendButton.style.display = "none";
                    recordingUI.style.display = "flex";
                    
                    timerInterval = setInterval(() => {
                        if (!isPaused) {
                            recordSeconds++;
                            updateTimerDisplay();
                        }
                    }, 1000);
                    
                } catch (e) {
                    window.customAlert("Microphone permission denied or error accessing microphone: " + e.message);
                }
            });

            cancelRecordButton.addEventListener('click', () => {
                isCancelled = true;
                if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                    mediaRecorder.stop();
                    mediaRecorder.stream.getTracks().forEach(track => track.stop());
                }
                audioChunks = []; // discard
                stopRecordingUI();
            });

            pauseRecordButton.addEventListener('click', () => {
                if (mediaRecorder && mediaRecorder.state === 'recording') {
                    mediaRecorder.requestData();
                    mediaRecorder.pause();
                    mediaRecorder.stream.getAudioTracks().forEach(t => t.enabled = false);
                    isPaused = true;
                    pauseRecordButton.innerHTML = "▶️";
                    recordingIndicator.style.animation = "none";
                    recordingIndicator.style.opacity = "0.5";
                } else if (mediaRecorder && mediaRecorder.state === 'paused') {
                    mediaRecorder.stream.getAudioTracks().forEach(t => t.enabled = true);
                    mediaRecorder.resume();
                    isPaused = false;
                    pauseRecordButton.innerHTML = "⏸️";
                    recordingIndicator.style.animation = "glow-pulse 1.5s infinite";
                    recordingIndicator.style.opacity = "1";
                }
            });

            sendRecordButton.addEventListener('click', () => {
                if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                    if (mediaRecorder.state === 'paused') {
                        mediaRecorder.resume();
                    }
                    mediaRecorder.stop();
                    mediaRecorder.stream.getTracks().forEach(track => track.stop());
                }
                stopRecordingUI();
            });

            $("#sendButton").click(async function() {
                var message = "" + document.getElementById("messageField").value;
                if (message.trim() === "" && pendingFiles.length === 0) return;
                
                document.getElementById("sendButton").disabled = true;

                let fileTags = [];
                if (pendingFiles.length > 0) {
                    for (let i = 0; i < pendingFiles.length; i++) {
                        const file = pendingFiles[i];
                        const formData = new FormData();
                        formData.append('chat_file', file);

                        try {
                            const response = await fetch('../../uploadChatFile.php', {
                                method: 'POST',
                                body: formData
                            });
                            
                            const result = await response.json();
                            if (result.success) {
                                fileTags.push(`[FILE:${result.path}:${result.original_name}]`);
                            } else {
                                document.getElementById("ErrorField").innerHTML = result.error || `Failed to upload ${file.name}.`;
                                document.getElementById("sendButton").disabled = false;
                                return;
                            }
                        } catch (e) {
                            document.getElementById("ErrorField").innerHTML = `Error uploading ${file.name}.`;
                            document.getElementById("sendButton").disabled = false;
                            return;
                        }
                    }
                }

                let finalMessage = message;

                if (replyingToUsername && replyingToText !== null) {
                    finalMessage = `[REPLY:${replyingToUsername}]${replyingToText}[/REPLY]\n` + finalMessage;
                    cancelReply();
                }

                if (fileTags.length > 0) {
                    const allTags = fileTags.join("\n");
                    finalMessage = finalMessage ? (finalMessage + "\n" + allTags) : allTags;
                }

                var messageEncoded = encodeURIComponent(finalMessage);

                var payload = {
                    type: 'group',
                    groupId: group_id,
                    tname: tname,
                    message: messageEncoded
                };

                if (ws.readyState === WebSocket.OPEN) {
                    ws.send(JSON.stringify(payload));
                    document.getElementById("messageField").value = "";
                    document.getElementById("ErrorField").innerHTML = "";
                    
                    pendingFiles = [];
                    chatFileInput.value = '';
                    attachButton.innerHTML = "📎";
                    attachButton.style.color = "";
                } else {
                    document.getElementById("ErrorField").innerHTML = "WebSocket is not connected.";
                }
                
                document.getElementById("sendButton").disabled = false;
            });
        });
    </script>
    <div id="destroyGroupModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3 style="color:#fff; margin-bottom: 20px;">Destroy Group</h3>
            <p style="color:#ccc; margin-bottom: 30px;">Are you sure you want to completely destroy this group?</p>
            <div class="custom-modal-actions">
                <button onclick="closeDestroyModal()" class="btn-cancel">Cancel</button>
                <button id="confirmDestroyBtn" class="btn-confirm">Destroy</button>
            </div>
        </div>
    </div>
    
    <div id="deleteMessageModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3 style="color:#fff; margin-bottom: 20px;">Confirm Deletion</h3>
            <p style="color:#ccc; margin-bottom: 30px;">Are you sure you want to delete this message?</p>
            <div class="custom-modal-actions">
                <button onclick="closeDeleteMessageModal()" class="btn-cancel">Cancel</button>
                <button onclick="confirmDeleteMessage()" class="btn-confirm">Delete</button>
            </div>
        </div>
    </div>

    <div id="kickMemberModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3 style="color:#fff; margin-bottom: 20px;">Kick Member</h3>
            <p style="color:#ccc; margin-bottom: 30px;">Are you sure you want to kick <span id="kickMemberName" style="color:#F76D57; font-weight:bold;"></span>?</p>
            <div class="custom-modal-actions">
                <button onclick="closeKickMemberModal()" class="btn-cancel">Cancel</button>
                <button onclick="confirmKickMember()" class="btn-confirm">Kick</button>
            </div>
        </div>
    </div>

    <div id="promoteMemberModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3 style="color:#fff; margin-bottom: 20px;">Promote Member</h3>
            <p style="color:#ccc; margin-bottom: 30px;">Are you sure you want to promote <span id="promoteMemberName" style="color:#3b82f6; font-weight:bold;"></span> to Admin?</p>
            <div class="custom-modal-actions">
                <button onclick="closePromoteMemberModal()" class="btn-cancel">Cancel</button>
                <button onclick="confirmPromoteMember()" class="btn-confirm" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">Promote</button>
            </div>
        </div>
    </div>

    <div id="demoteMemberModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3 style="color:#fff; margin-bottom: 20px;">Demote Member</h3>
            <p style="color:#ccc; margin-bottom: 30px;">Are you sure you want to demote <span id="demoteMemberName" style="color:#f59e0b; font-weight:bold;"></span> back to a normal member?</p>
            <div class="custom-modal-actions">
                <button onclick="closeDemoteMemberModal()" class="btn-cancel">Cancel</button>
                <button onclick="confirmDemoteMember()" class="btn-confirm" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">Demote</button>
            </div>
        </div>
    </div>

    <div id="leaveGroupModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3 style="color:#fff; margin-bottom: 20px;">Leave Group</h3>
            <p style="color:#ccc; margin-bottom: 30px;">Are you sure you want to leave this group?</p>
            <div class="custom-modal-actions">
                <button onclick="closeLeaveGroupModal()" class="btn-cancel">Cancel</button>
                <button onclick="confirmLeaveGroup()" class="btn-confirm">Leave</button>
            </div>
        </div>
    </div>

    <div id="addMemberModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3 style="color:#fff; margin-bottom: 20px;">Add Member</h3>
            <p style="color:#ccc; margin-bottom: 30px;">Are you sure you want to invite <span id="addMemberName" style="color:#22c55e; font-weight:bold;"></span> to this group?</p>
            <div class="custom-modal-actions">
                <button onclick="closeAddMemberModal()" class="btn-cancel">Cancel</button>
                <button onclick="confirmAddMember()" class="btn-confirm" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);">Add</button>
            </div>
        </div>
    </div>

</body>
</html>

<?php
if (isset($_POST) && isset($_POST["changePicButton"])) {
    if ($_FILES['pic']['name'] != "") {
        $name = $_FILES["pic"]["name"];
        $type = substr($name, strlen($name) - 3, strlen($name) - 1);
        if ($type == "png") {
            define('MB', 1024000);
            $size = round((($_FILES["pic"]["size"]) / MB), 0);
            if ($size <= 1) {
                $tmp_name = $_FILES["pic"]["tmp_name"];
                $path = "../../Extra/styles/images/groups_images/i" . $_REQUEST["group_id"] . ".png";
                if (move_uploaded_file($tmp_name, $path)) {
                    echo
                    "
                        <script>
                            window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Successfully Changed');
                        </script>
                        ";
                } else {
                    echo
                    "
                        <script>
                            window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Error');
                        </script>
                        ";
                }
            } else {
                echo
                "
                        <script>
                            window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Size is bigger than 1 MB');
                        </script>
                        ";
            }
        } else {
            echo
            "
                        <script>
                            window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Type is not PNG');
                        </script>
                        ";
        }
    } else {
        echo
        "
                        <script>
                            window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Invalid');
                        </script>
                        ";
    }
}

if (isset($_POST) && isset($_POST["changeBgButton"])) {
    if ($_FILES['bgPic']['name'] != "") {
        $name = $_FILES["bgPic"]["name"];
        $type = substr($name, strlen($name) - 3, strlen($name) - 1);
        if (strtolower($type) == "png") {
            define('MB_BG', 1048576);
            $size = round((($_FILES["bgPic"]["size"]) / MB_BG), 0);
            if ($size <= 2) {
                $tmp_name = $_FILES["bgPic"]["tmp_name"];
                $path = "../../Extra/styles/images/chat_backgrounds/bg_g" . $_REQUEST["group_id"] . ".png";
                if (move_uploaded_file($tmp_name, $path)) {
                    echo "<script>window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Successfully Changed Background');</script>";
                } else {
                    echo "<script>window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Error uploading background');</script>";
                }
            } else {
                echo "<script>window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Size is bigger than 2 MB');</script>";
            }
        } else {
            echo "<script>window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Type is not PNG');</script>";
        }
    } else {
        echo "<script>window.pendingAlerts = window.pendingAlerts || []; window.pendingAlerts.push('Invalid file');</script>";
    }
}
?>
