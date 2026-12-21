<?php

namespace Spatie\Newsletter\Drivers;

use Exception;
use InvalidArgumentException;
use Resend;
use Resend\Client;
use Resend\Exceptions\ErrorException;
use Spatie\Newsletter\Support\Lists;

class ResendDriver implements Driver
{
    protected Client $resend;

    protected Lists $lists;

    protected string|false $lastError = false;

    public static function make(array $arguments, Lists $lists): self
    {
        return new self($arguments, $lists);
    }

    public function __construct(array $arguments, Lists $lists)
    {
        $this->resend = $arguments['client'] ?? Resend::client($arguments['api_key'] ?? '');

        $this->lists = $lists;
    }

    public function getApi(): Client
    {
        return $this->resend;
    }

    public function subscribe(
        string $email,
        array $properties = [],
        string $listName = '',
        array $options = []
    ): array|false {
        return $this->tryRequest(function () use ($email, $properties, $listName, $options) {
            $segmentId = $this->getSegmentId($listName);

            $contact = $this->resend->contacts->create(array_merge($options, $properties, [
                'email' => $email,
                'unsubscribed' => false,
            ]));

            $this->resend->contacts->segments->add($contact->id, $segmentId);

            return $this->getContact($email);
        });
    }

    public function subscribeOrUpdate(
        string $email,
        array $properties = [],
        string $listName = '',
        array $options = []
    ): array|false {
        return $this->tryRequest(function () use ($email, $properties, $listName, $options) {
            $segmentId = $this->getSegmentId($listName);
            $fields = array_merge($options, $properties);
            unset($fields['email'], $fields['unsubscribed']);

            $contact = $this->getContact($email);

            if (! $contact) {
                $contactId = $this->resend->contacts->create(array_merge($fields, [
                    'unsubscribed' => false,
                    'email' => $email,
                ]))->id;

                $this->resend->contacts->segments->add($contactId, $segmentId);

                return $this->getContact($email);
            }

            if ($fields !== []) {
                $this->resend->contacts->update(rawurlencode($email), $fields);
            }

            if (! $this->inSegment($contact['id'], $segmentId)) {
                $this->resend->contacts->segments->add($contact['id'], $segmentId);
            }

            return $this->getContact($email);
        });
    }

    public function unsubscribe(string $email, string $listName = ''): array|false
    {
        return $this->tryRequest(function () use ($email, $listName) {
            $this->resend->contacts->segments->remove(rawurlencode($email), $this->getSegmentId($listName));

            return $this->getContact($email);
        });
    }

    public function delete(string $email, string $listName = ''): bool
    {
        return (bool) $this->tryRequest(function () use ($email, $listName) {
            $this->resend->contacts->segments->remove(rawurlencode($email), $this->getSegmentId($listName));

            return true;
        });
    }

    public function getMember(string $email, string $listName = ''): array|false
    {
        return $this->tryRequest(function () use ($email, $listName) {
            $segmentId = $this->getSegmentId($listName);
            $contact = $this->getContact($email);

            if (! $contact) {
                return false;
            }

            return $this->inSegment($contact['id'], $segmentId) ? $contact : false;
        });
    }

    public function hasMember(string $email, string $listName = ''): bool
    {
        return $this->getMember($email, $listName) !== false;
    }

    public function isSubscribed(string $email, string $listName = ''): bool
    {
        $contact = $this->getMember($email, $listName);

        return $contact !== false && ! ($contact['unsubscribed'] ?? false);
    }

    public function getLastError(): string|false
    {
        return $this->lastError;
    }

    public function lastActionSucceeded(): bool
    {
        return $this->lastError === false;
    }

    protected function getContact(string $email): array|false
    {
        try {
            return $this->resend->contacts->get(rawurlencode($email))->toArray();
        } catch (ErrorException $exception) {
            if ($exception->getErrorCode() === 404) {
                return false;
            }

            throw $exception;
        }
    }

    protected function inSegment(string $contactId, string $segmentId): bool
    {
        $options = ['limit' => 100];

        do {
            $page = $this->resend->contacts->segments->list($contactId, $options);
            $lastId = null;

            foreach ($page as $segment) {
                if ($segment->id === $segmentId) {
                    return true;
                }

                $lastId = $segment->id;
            }

            $options['after'] = $lastId;
        } while (($page['has_more'] ?? false) && $lastId !== null);

        return false;
    }

    protected function getSegmentId(string $listName): string
    {
        $list = $this->lists->findByName($listName);
        $segmentId = $list->properties['id'] ?? null;

        if (! is_string($segmentId) || $segmentId === '') {
            throw new InvalidArgumentException("The Resend segment id for `{$list->getName()}` must be a non-empty string.");
        }

        return $segmentId;
    }

    protected function tryRequest(callable $callback): mixed
    {
        try {
            $result = $callback();

            $this->lastError = false;

            return $result;
        } catch (Exception $exception) {
            $this->lastError = $exception->getMessage();

            return false;
        }
    }
}
