<?php

$deps['listener'] = new class () {
    /**
     * @var callable[]
     */
    private $listeners = [];

    /**
     * Provide all relevant listeners with an event to process.
     *
     * @param object $event The object to process.
     *
     * @return object The Event that was passed, now modified by listeners.
     */
    public function dispatch($event)
    {
        $eventName = $this->getEventName($event);
        $listeners = $this->getListenersForEvent($event);

        foreach ($listeners as $listener) {
            $event = $listener($event, $eventName, $this);
        }

        return $event;
    }

    /**
     * Dispatch an event made of a name and a payload, the values of the payload are its public properties
     * (`$event->user`), the name is `$event->name`. Used by the built-in services, see the wiki.
     *
     * @return object|null The event, null when nobody listens to it
     */
    public function emit(string $name, array $data = [])
    {
        if (empty($this->listeners[$name])) {
            return null;
        }

        $event = new class ($name) extends stdClass {
            public $name;

            public function __construct(string $name)
            {
                $this->name = $name;
            }

            public function getCrystalEventName()
            {
                return $this->name;
            }
        };

        foreach ($data as $key => $value) {
            $event->{$key} = $value;
        }

        return $this->dispatch($event);
    }

    /**
     * Whether an event has listeners.
     */
    public function listening(string $eventName): bool
    {
        return !empty($this->listeners[$eventName]);
    }

    public function on(string $eventName, callable $callback)
    {
        if (empty($this->listeners[$eventName])) {
            $this->listeners[$eventName] = [];
        }

        $this->listeners[$eventName][] = $callback;
    }

    public function off(string $eventName)
    {
        $this->listeners[$eventName] = [];
    }

    /**
     * @param object $event An event for which to return the relevant listeners.
     *
     * @return iterable<callable> An iterable (array, iterator, or generator) of callables. Each callable MUST be type-compatible with $event.
     */
    public function getListenersForEvent($event)
    {
        return $this->listeners[$this->getEventName($event)] ?? [];
    }

    private function getEventName($event)
    {
        if (!is_object($event)) {
            return $event;
        }

        if (method_exists($event, 'getCrystalEventName')) {
            return $event->getCrystalEventName();
        }

        if (method_exists($event, 'getEventName')) {
            return $event->getEventName();
        }

        return get_class($event);
    }
};
