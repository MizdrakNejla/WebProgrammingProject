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
        return $this->messageDao->updateMessage($messageId, $newContent);
    }

    public function deleteMessage($messageId)
    {
        return $this->messageDao->deleteMessage($messageId);
    }
}
?>
