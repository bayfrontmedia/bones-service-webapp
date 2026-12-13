# Web app service: WebAppService class

The constructor accepts the service [configuration array](setup.md#configuration) as `$config`,
and throws a `Bayfront\BonesService\WebApp\Exceptions\WebAppServiceException` if the service is unable to start.

The `WebAppService` class contains the following Bones services:

- [EventService](https://github.com/bayfrontmedia/bones/blob/master/docs/services/events.md) as `$this->events`
- [FilterService](https://github.com/bayfrontmedia/bones/blob/master/docs/services/filters.md) as `$this->filters`
- [Response](https://github.com/bayfrontmedia/bones/blob/master/docs/services/response.md) as `$this->response`
- [Router](https://github.com/bayfrontmedia/bones/blob/master/docs/services/router.md) as `$this->router`
- [Translation](https://github.com/bayfrontmedia/translation) as `$this->translate`
- [Veil](https://github.com/bayfrontmedia/bones/blob/master/docs/services/veil.md) as `$this->veil`