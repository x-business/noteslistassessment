<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Mime\Email;

class FileEmailService
{
    private $filesystem;
    private $emailDirectory;

    public function __construct(string $projectDir)
    {
        $this->filesystem = new Filesystem();
        $this->emailDirectory = $projectDir . '/var/emails';
        
        // Create directory if it doesn't exist
        if (!$this->filesystem->exists($this->emailDirectory)) {
            $this->filesystem->mkdir($this->emailDirectory);
        }
    }

    public function send(Email $email): void
    {
        $filename = date('Y-m-d_H-i-s') . '_' . uniqid() . '.txt';
        $filepath = $this->emailDirectory . '/' . $filename;

        $from = $email->getFrom();
        $to = $email->getTo();
        
        $content = "From: " . ($from ? $from[0]->toString() : 'N/A') . "\n";
        $content .= "To: " . ($to ? $to[0]->toString() : 'N/A') . "\n";
        $content .= "Subject: " . ($email->getSubject() ?? 'N/A') . "\n";
        $content .= "\n";
        $content .= $email->getTextBody() ?? $email->getHtmlBody() ?? '';

        $this->filesystem->dumpFile($filepath, $content);
    }
}

