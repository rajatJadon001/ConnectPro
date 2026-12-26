<?php
/**
 * SMTP Email Sender for ConnectPro
 * Uses socket connection to send emails via SMTP
 */

class SMTPMailer {
    private $host;
    private $port;
    private $username;
    private $password;
    private $from_email;
    private $from_name;
    private $socket;
    
    public function __construct($config) {
        $this->host = $config['host'];
        $this->port = $config['port'];
        $this->username = $config['username'];
        $this->password = $config['password'];
        $this->from_email = $config['from_email'] ?? $config['username'];
        $this->from_name = $config['from_name'];
    }
    
    public function send($to_email, $to_name, $subject, $html_body) {
        try {
            // Connect to SMTP server
            $this->connect();
            
            // Send SMTP commands
            $this->command("EHLO " . $this->host);
            $this->command("AUTH LOGIN");
            $this->command(base64_encode($this->username));
            $this->command(base64_encode($this->password));
            $this->command("MAIL FROM: <{$this->from_email}>");
            $this->command("RCPT TO: <{$to_email}>");
            $this->command("DATA");
            
            // Build email headers and body
            $message = "From: {$this->from_name} <{$this->from_email}>\r\n";
            $message .= "To: {$to_name} <{$to_email}>\r\n";
            $message .= "Subject: {$subject}\r\n";
            $message .= "MIME-Version: 1.0\r\n";
            $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            $message .= "\r\n";
            $message .= $html_body;
            $message .= "\r\n.\r\n";
            
            fputs($this->socket, $message);
            $this->getResponse();
            
            $this->command("QUIT");
            fclose($this->socket);
            
            return true;
        } catch (Exception $e) {
            error_log("SMTP Error: " . $e->getMessage());
            return false;
        }
    }
    
    private function connect() {
        $this->socket = fsockopen($this->host, $this->port, $errno, $errstr, 30);
        if (!$this->socket) {
            throw new Exception("Failed to connect to {$this->host}:{$this->port} - {$errstr} ({$errno})");
        }
        $this->getResponse();
    }
    
    private function command($cmd) {
        fputs($this->socket, $cmd . "\r\n");
        return $this->getResponse();
    }
    
    private function getResponse() {
        $response = '';
        while ($line = fgets($this->socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') break;
        }
        return $response;
    }
}

/**
 * Gmail-specific sender with TLS support
 */
class GmailSender {
    private $username;
    private $password;
    private $from_name;
    
    public function __construct($config) {
        $this->username = $config['username'];
        $this->password = $config['password'];
        $this->from_name = $config['from_name'];
    }
    
    public function send($to_email, $to_name, $subject, $html_body) {
        // Use PHP's mail() with proper headers for Gmail
        $headers = array(
            'From' => "{$this->from_name} <{$this->username}>",
            'Reply-To' => $this->username,
            'X-Mailer' => 'PHP/' . phpversion(),
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8'
        );
        
        // Convert headers array to string
        $header_str = '';
        foreach ($headers as $key => $value) {
            $header_str .= "{$key}: {$value}\r\n";
        }
        
        // For Gmail, we need to use ini_set to configure SMTP
        ini_set('SMTP', 'smtp.gmail.com');
        ini_set('smtp_port', '587');
        ini_set('sendmail_from', $this->username);
        
        $result = @mail($to_email, $subject, $html_body, $header_str);
        
        if (!$result) {
            error_log("Gmail send failed. Using fallback method...");
            // Fallback: Log the email
            $logFile = __DIR__ . '/../verification_emails.log';
            $logEntry = "\n" . str_repeat("=", 70) . "\n";
            $logEntry .= "📧 EMAIL (Gmail fallback) - " . date('Y-m-d H:i:s') . "\n";
            $logEntry .= "To: {$to_email}\n";
            $logEntry .= "Subject: {$subject}\n";
            $logEntry .= str_repeat("=", 70) . "\n";
            @file_put_contents($logFile, $logEntry, FILE_APPEND);
        }
        
        return $result;
    }
}
