<?php
/**
 * Email Sending Utility using Gmail SMTP
 * Handles all email notifications for the application
 */

class Mailer {
    private $smtp_host;
    private $smtp_port;
    private $smtp_user;
    private $smtp_pass;
    private $from_email;
    private $from_name;
    private $enabled;
    
    public function __construct() {
        $this->smtp_host  = SMTP_HOST;
        $this->smtp_port  = SMTP_PORT;
        $this->smtp_user  = SMTP_USER;
        $this->smtp_pass  = SMTP_PASS;
        $this->from_email = SMTP_FROM;
        $this->from_name  = SMTP_FROM_NAME;
        $this->enabled    = SMTP_ENABLED;
    }
    
    /**
     * Send email using SMTP
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $message Email body (plain text or HTML)
     * @param bool $isHtml Whether message is HTML
     * @return bool Success status
     */
    public function send($to, $subject, $message, $isHtml = false) {
        if (!$this->enabled) {
            return false;
        }
        
        // Fallback to PHP mail() if SMTP is not available
        if (!$this->canUseSMTP()) {
            return $this->sendViaPHPMail($to, $subject, $message, $isHtml);
        }
        
        try {
            // Connect to SMTP server
            $socket = fsockopen($this->smtp_host, $this->smtp_port, $errno, $errstr, 10);
            
            if (!$socket) {
                error_log("SMTP Connection Failed: $errstr ($errno)");
                return $this->sendViaPHPMail($to, $subject, $message, $isHtml);
            }
            
            // Read server response
            $this->readResponse($socket);
            
            // Send EHLO
            $this->sendCommand($socket, "EHLO " . gethostname());
            $this->readResponse($socket);
            
            // Start TLS
            $this->sendCommand($socket, "STARTTLS");
            $this->readResponse($socket);
            
            // Enable crypto
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return $this->sendViaPHPMail($to, $subject, $message, $isHtml);
            }
            
            // Send EHLO again after TLS
            $this->sendCommand($socket, "EHLO " . gethostname());
            $this->readResponse($socket);
            
            // Authenticate
            $this->sendCommand($socket, "AUTH LOGIN");
            $this->readResponse($socket);
            
            $this->sendCommand($socket, base64_encode($this->smtp_user));
            $this->readResponse($socket);
            
            $this->sendCommand($socket, base64_encode($this->smtp_pass));
            $response = $this->readResponse($socket);
            
            if (strpos($response, '235') === false) {
                fclose($socket);
                error_log("SMTP Authentication Failed");
                return $this->sendViaPHPMail($to, $subject, $message, $isHtml);
            }
            
            // Send email
            $this->sendCommand($socket, "MAIL FROM:<" . $this->from_email . ">");
            $this->readResponse($socket);
            
            $this->sendCommand($socket, "RCPT TO:<" . $to . ">");
            $this->readResponse($socket);
            
            $this->sendCommand($socket, "DATA");
            $this->readResponse($socket);
            
            // Prepare headers
            $headers = "From: " . $this->from_name . " <" . $this->from_email . ">\r\n";
            $headers .= "To: " . $to . "\r\n";
            $headers .= "Subject: " . $subject . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            
            if ($isHtml) {
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            } else {
                $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            }
            
            $headers .= "Content-Transfer-Encoding: 8bit\r\n";
            $headers .= "Date: " . date('r') . "\r\n";
            
            // Send message
            $body = $headers . "\r\n" . $message;
            fputs($socket, $body . "\r\n.\r\n");
            $this->readResponse($socket);
            
            // Close connection
            $this->sendCommand($socket, "QUIT");
            fclose($socket);
            
            return true;
            
        } catch (Exception $e) {
            error_log("SMTP Error: " . $e->getMessage());
            return $this->sendViaPHPMail($to, $subject, $message, $isHtml);
        }
    }
    
    /**
     * Fallback to PHP mail() function
     */
    private function sendViaPHPMail($to, $subject, $message, $isHtml = false) {
        $headers = "From: " . $this->from_name . " <" . $this->from_email . ">\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        
        if ($isHtml) {
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        } else {
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        }
        
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        
        return @mail($to, $subject, $message, $headers);
    }
    
    /**
     * Send SMTP command
     */
    private function sendCommand(&$socket, $cmd) {
        fputs($socket, $cmd . "\r\n");
    }
    
    /**
     * Read SMTP response
     */
    private function readResponse(&$socket) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        return $response;
    }
    
    /**
     * Check if SMTP can be used
     */
    private function canUseSMTP() {
        return !empty($this->smtp_host) && !empty($this->smtp_user) && !empty($this->smtp_pass);
    }
    
    /**
     * Send to multiple recipients
     * @param array $recipients Array of email addresses
     * @param string $subject Email subject
     * @param string $message Email body
     * @param bool $isHtml Whether message is HTML
     * @return array Results ['sent' => count, 'failed' => count]
     */
    public function sendBulk($recipients, $subject, $message, $isHtml = false) {
        $results = ['sent' => 0, 'failed' => 0];
        
        foreach ($recipients as $email) {
            if (is_array($email)) {
                $to = $email['email'] ?? $email['to'] ?? '';
            } else {
                $to = $email;
            }
            
            if ($this->send($to, $subject, $message, $isHtml)) {
                $results['sent']++;
            } else {
                $results['failed']++;
            }
        }
        
        return $results;
    }
}

/**
 * Helper function to send email
 */
function sendEmail($to, $subject, $message, $isHtml = false) {
    $mailer = new Mailer();
    return $mailer->send($to, $subject, $message, $isHtml);
}

/**
 * Helper function to send emails in bulk
 */
function sendBulkEmail($recipients, $subject, $message, $isHtml = false) {
    $mailer = new Mailer();
    return $mailer->sendBulk($recipients, $subject, $message, $isHtml);
}
