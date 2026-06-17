<?php
namespace MosesConnector;

final class ImportMail
{
    /**
     * @var \User[]
     */
    private $recipients;

    private $messages = [];
    private $errors = [];

    public function __construct(string $recipient_role)
    {
        $this->getRecipientsByRole($recipient_role);
    }

    private function getRecipientsByRole(string $recipient_role): void
    {
        $role_id = \RolePersistence::getRoleIdByName($recipient_role);

        $query = "SELECT DISTINCT user_id
                  FROM (
                    SELECT `userid` AS `user_id`
                    FROM `roles_user`
                    WHERE `roleid` = :role_id

                    UNION ALL

                    SELECT `user_id`
                    FROM `roles_studipperms` AS `rsp`
                    JOIN `auth_user_md5` AS `aum` ON (`rsp`.`permname` = `aum`.`perms`)
                    WHERE `rsp`.`roleid` = :role_id
                  ) AS tmp";
        $user_ids = \DBManager::get()->fetchFirst($query, [':role_id' => $role_id]);

        $this->recipients = \User::findMany($user_ids);
    }

    public function addMessage(string $message): void
    {
        $this->messages[] = $message;
    }

    public function addMessages(array $messages): void
    {
        foreach ($messages as $message) {
            $this->addMessage($message);
        }
    }

    public function addError(string $error): void
    {
        $this->errors[] = $error;
    }

    public function addErrors(array $errors): void
    {
        foreach ($errors as $error) {
            $this->addError($error);
        }
    }

    public function send(string $subject, \User $initiator): void
    {
        $message  = '<p>Sehr geehrte/r %s</p>';
        $message .= sprintf(
            '<p>ein Import der Daten von MosesMed wurde am %s um %s durch %s durchgeführt.</p>',
            strtotime('%x'),
            strtotime('%X'),
            $initiator->getFullName()
        );
        $message .= '<p>Ergebnis des Imports:</p>';
        $message .= '<ul>';
        foreach ($this->messages as $m) {
            $message .= "<li>{$m}</li>";
        }
        $message .= '</ul>';

        if (count($this->errors) > 0) {
            $message .= '<p>Darüber hinaus sind folgende Fehler aufgetreten:</p>';
            $message .= '<ul>';
            foreach ($this->errors as $error) {
                $message .= "<li>{$error}</li>";
            }
            $message .= '</ul>';
        }

        foreach ($this->recipients as $recipient) {
            \messaging::sendSystemMessage(
                $recipient,
                $subject,
                sprintf($message, $recipient->getFullName())
            );
        }
    }
}
