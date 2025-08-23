<?php
/**
 * Collaboration Manager - Simple Collaboration System
 * Allows users to share and collaborate on articles
 */

class CollaborationManager {
    private $dataDir;
    private $sessionExpiry = 86400; // 24 hours
    
    public function __construct($dataDir = null) {
        $this->dataDir = $dataDir ?: sys_get_temp_dir() . '/collaboration';
        $this->ensureDataDirectory();
    }
    
    /**
     * Ensure data directory exists
     */
    private function ensureDataDirectory() {
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
    }
    
    /**
     * Create new collaboration session
     */
    public function createSession($data, $creatorEmail = null) {
        $sessionId = $this->generateSessionId();
        
        $sessionData = [
            'id' => $sessionId,
            'created_at' => time(),
            'updated_at' => time(),
            'creator_email' => $creatorEmail,
            'collaborators' => [],
            'data' => $data,
            'versions' => [
                [
                    'version' => 1,
                    'timestamp' => time(),
                    'author' => $creatorEmail ?: 'Anonymous',
                    'data' => $data,
                    'changes' => 'Initial version'
                ]
            ],
            'comments' => [],
            'status' => 'active'
        ];
        
        $this->saveSession($sessionId, $sessionData);
        
        return [
            'session_id' => $sessionId,
            'share_link' => $this->generateShareLink($sessionId),
            'edit_token' => $this->generateEditToken($sessionId)
        ];
    }
    
    /**
     * Get collaboration session
     */
    public function getSession($sessionId) {
        $sessionFile = $this->getSessionFile($sessionId);
        
        if (!file_exists($sessionFile)) {
            return null;
        }
        
        $sessionData = json_decode(file_get_contents($sessionFile), true);
        
        // Check if session has expired
        if ($this->isSessionExpired($sessionData)) {
            $this->deleteSession($sessionId);
            return null;
        }
        
        return $sessionData;
    }
    
    /**
     * Update collaboration session
     */
    public function updateSession($sessionId, $data, $authorEmail = null, $changes = '') {
        $session = $this->getSession($sessionId);
        if (!$session) {
            throw new Exception('Session not found or expired');
        }
        
        // Create new version
        $newVersion = [
            'version' => count($session['versions']) + 1,
            'timestamp' => time(),
            'author' => $authorEmail ?: 'Anonymous',
            'data' => $data,
            'changes' => $changes ?: 'Updated article content'
        ];
        
        $session['data'] = $data;
        $session['updated_at'] = time();
        $session['versions'][] = $newVersion;
        
        // Keep only last 10 versions
        if (count($session['versions']) > 10) {
            $session['versions'] = array_slice($session['versions'], -10);
        }
        
        $this->saveSession($sessionId, $session);
        
        return $newVersion;
    }
    
    /**
     * Add collaborator to session
     */
    public function addCollaborator($sessionId, $email, $role = 'editor') {
        $session = $this->getSession($sessionId);
        if (!$session) {
            throw new Exception('Session not found or expired');
        }
        
        // Check if already a collaborator
        foreach ($session['collaborators'] as $collaborator) {
            if ($collaborator['email'] === $email) {
                return false; // Already added
            }
        }
        
        $session['collaborators'][] = [
            'email' => $email,
            'role' => $role, // 'editor', 'reviewer', 'viewer'
            'added_at' => time(),
            'last_active' => time()
        ];
        
        $session['updated_at'] = time();
        $this->saveSession($sessionId, $session);
        
        return true;
    }
    
    /**
     * Add comment to session
     */
    public function addComment($sessionId, $comment, $authorEmail = null, $section = null) {
        $session = $this->getSession($sessionId);
        if (!$session) {
            throw new Exception('Session not found or expired');
        }
        
        $commentData = [
            'id' => uniqid(),
            'text' => $comment,
            'author' => $authorEmail ?: 'Anonymous',
            'timestamp' => time(),
            'section' => $section, // Optional: which section of the article
            'replies' => []
        ];
        
        $session['comments'][] = $commentData;
        $session['updated_at'] = time();
        
        $this->saveSession($sessionId, $session);
        
        return $commentData['id'];
    }
    
    /**
     * Reply to comment
     */
    public function replyToComment($sessionId, $commentId, $reply, $authorEmail = null) {
        $session = $this->getSession($sessionId);
        if (!$session) {
            throw new Exception('Session not found or expired');
        }
        
        $replyData = [
            'id' => uniqid(),
            'text' => $reply,
            'author' => $authorEmail ?: 'Anonymous',
            'timestamp' => time()
        ];
        
        // Find and update the comment
        foreach ($session['comments'] as &$comment) {
            if ($comment['id'] === $commentId) {
                $comment['replies'][] = $replyData;
                break;
            }
        }
        
        $session['updated_at'] = time();
        $this->saveSession($sessionId, $session);
        
        return $replyData['id'];
    }
    
    /**
     * Get version history
     */
    public function getVersionHistory($sessionId) {
        $session = $this->getSession($sessionId);
        if (!$session) {
            return null;
        }
        
        return $session['versions'];
    }
    
    /**
     * Get specific version
     */
    public function getVersion($sessionId, $version) {
        $session = $this->getSession($sessionId);
        if (!$session) {
            return null;
        }
        
        foreach ($session['versions'] as $v) {
            if ($v['version'] == $version) {
                return $v;
            }
        }
        
        return null;
    }
    
    /**
     * Export session data
     */
    public function exportSession($sessionId, $format = 'json') {
        $session = $this->getSession($sessionId);
        if (!$session) {
            throw new Exception('Session not found or expired');
        }
        
        switch ($format) {
            case 'json':
                return json_encode($session, JSON_PRETTY_PRINT);
                
            case 'summary':
                return $this->generateSessionSummary($session);
                
            default:
                throw new Exception('Unsupported export format');
        }
    }
    
    /**
     * Generate session summary
     */
    private function generateSessionSummary($session) {
        $summary = "Collaboration Session Summary\n";
        $summary .= "============================\n\n";
        $summary .= "Session ID: {$session['id']}\n";
        $summary .= "Created: " . date('Y-m-d H:i:s', $session['created_at']) . "\n";
        $summary .= "Last Updated: " . date('Y-m-d H:i:s', $session['updated_at']) . "\n";
        $summary .= "Creator: " . ($session['creator_email'] ?: 'Anonymous') . "\n";
        $summary .= "Collaborators: " . count($session['collaborators']) . "\n";
        $summary .= "Versions: " . count($session['versions']) . "\n";
        $summary .= "Comments: " . count($session['comments']) . "\n\n";
        
        // Collaborators
        if (!empty($session['collaborators'])) {
            $summary .= "Collaborators:\n";
            foreach ($session['collaborators'] as $collab) {
                $summary .= "- {$collab['email']} ({$collab['role']})\n";
            }
            $summary .= "\n";
        }
        
        // Version history
        $summary .= "Version History:\n";
        foreach ($session['versions'] as $version) {
            $summary .= "v{$version['version']} - " . date('Y-m-d H:i:s', $version['timestamp']);
            $summary .= " by {$version['author']}: {$version['changes']}\n";
        }
        
        return $summary;
    }
    
    /**
     * Clean expired sessions
     */
    public function cleanExpiredSessions() {
        $files = glob($this->dataDir . '/session_*.json');
        $cleaned = 0;
        
        foreach ($files as $file) {
            $sessionData = json_decode(file_get_contents($file), true);
            if ($sessionData && $this->isSessionExpired($sessionData)) {
                unlink($file);
                $cleaned++;
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Get active sessions count
     */
    public function getActiveSessionsCount() {
        $files = glob($this->dataDir . '/session_*.json');
        $active = 0;
        
        foreach ($files as $file) {
            $sessionData = json_decode(file_get_contents($file), true);
            if ($sessionData && !$this->isSessionExpired($sessionData)) {
                $active++;
            }
        }
        
        return $active;
    }
    
    /**
     * Generate unique session ID
     */
    private function generateSessionId() {
        return 'collab_' . uniqid() . '_' . substr(md5(random_bytes(16)), 0, 8);
    }
    
    /**
     * Generate share link
     */
    private function generateShareLink($sessionId) {
        $baseUrl = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $protocol = isset($_SERVER['HTTPS']) ? 'https' : 'http';
        return "{$protocol}://{$baseUrl}/collaborate.php?session={$sessionId}";
    }
    
    /**
     * Generate edit token
     */
    private function generateEditToken($sessionId) {
        return hash('sha256', $sessionId . 'edit_token_salt' . time());
    }
    
    /**
     * Get session file path
     */
    private function getSessionFile($sessionId) {
        return $this->dataDir . '/session_' . $sessionId . '.json';
    }
    
    /**
     * Save session data
     */
    private function saveSession($sessionId, $data) {
        $sessionFile = $this->getSessionFile($sessionId);
        file_put_contents($sessionFile, json_encode($data, JSON_PRETTY_PRINT));
    }
    
    /**
     * Delete session
     */
    private function deleteSession($sessionId) {
        $sessionFile = $this->getSessionFile($sessionId);
        if (file_exists($sessionFile)) {
            unlink($sessionFile);
        }
    }
    
    /**
     * Check if session is expired
     */
    private function isSessionExpired($sessionData) {
        return (time() - $sessionData['updated_at']) > $this->sessionExpiry;
    }
    
    /**
     * Validate session access
     */
    public function validateAccess($sessionId, $email = null, $token = null) {
        $session = $this->getSession($sessionId);
        if (!$session) {
            return false;
        }
        
        // Creator always has access
        if ($email && $session['creator_email'] === $email) {
            return true;
        }
        
        // Check if user is a collaborator
        if ($email) {
            foreach ($session['collaborators'] as $collaborator) {
                if ($collaborator['email'] === $email) {
                    return true;
                }
            }
        }
        
        // Check edit token (for anonymous access)
        if ($token) {
            $validToken = $this->generateEditToken($sessionId);
            return hash_equals($validToken, $token);
        }
        
        return false;
    }
    
    /**
     * Get collaboration statistics
     */
    public function getStatistics() {
        $files = glob($this->dataDir . '/session_*.json');
        $stats = [
            'total_sessions' => 0,
            'active_sessions' => 0,
            'total_collaborators' => 0,
            'total_versions' => 0,
            'total_comments' => 0
        ];
        
        foreach ($files as $file) {
            $sessionData = json_decode(file_get_contents($file), true);
            if ($sessionData) {
                $stats['total_sessions']++;
                
                if (!$this->isSessionExpired($sessionData)) {
                    $stats['active_sessions']++;
                }
                
                $stats['total_collaborators'] += count($sessionData['collaborators']);
                $stats['total_versions'] += count($sessionData['versions']);
                $stats['total_comments'] += count($sessionData['comments']);
            }
        }
        
        return $stats;
    }
}

?>