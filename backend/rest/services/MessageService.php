<?php
require_once __DIR__ . '/../dao/MessageDao.php';

class MessageService
{
    private $messageDao;

    public function __construct()
    {
        $this->messageDao = new MessageDao();
    }

    public function send($senderId, $receiverId, $content)
    {
        if (empty($content)) {
            throw new Exception('Message content cannot be empty');
        }
        if (strlen($content) > 1000) {
            throw new Exception('Message too long (max 1000 characters)');
        }
        if ($senderId == $receiverId) {
            throw new Exception('Cannot send message to yourself');
        }

        return $this->messageDao->send($senderId, $receiverId, $content);
    }

    public function getAll()
    {
        return $this->messageDao->getAll();
    }

    public function getById($messageId)
    {
        return $this->messageDao->getById($messageId);
    }

    public function updateMessage($messageId, $newContent)
    {
        if (empty($newContent)) {
            throw new Exception('Message content cannot be empty');
        }

        return $this->messageDao->updateMessage($messageId, $newContent);
    }

    public function deleteMessage($messageId)
    {
        return $this->messageDao->deleteMessage($messageId);
    }
}
?>