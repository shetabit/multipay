# Contributing

Contributions are **welcome** and will be fully **credited**.

We accept contributions via Pull Requests on [Github](https://github.com/shetabit/multipay).

## Running the checks

Every pull request is checked by GitHub Actions. You can run the very same checks before pushing:

```bash
composer ci          # coding style, static analysis and the test suite
```

The single checks are available as ``$ composer test``, ``$ composer check-style`` and ``$ composer analyse``.

If you do not have PHP installed on your machine, the shipped `Dockerfile` and `Makefile` run everything inside a
container instead: ``$ make ci`` (see ``$ make help`` for every available target).

## Pull Requests

- **[PSR-2 Coding Standard](https://github.com/php-fig/fig-standards/blob/master/accepted/PSR-2-coding-style-guide.md)** - Check the code style with ``$ composer check-style`` and fix it with ``$ composer fix-style``.

- **Add tests!** - Your patch won't be accepted if it doesn't have tests.

- **Keep the static analysis green** - Run ``$ composer analyse``. PHPStan has to report no errors at all.

- **Keep the coverage up** - The code coverage of the test suite has to stay above 75%, which the CI pipeline checks. ``$ composer test-coverage`` reports it locally.

- **Do not talk to a gateway in a test** - The driver tests answer the HTTP calls of a driver from a queue of prepared responses, see `tests/Drivers/DriverTestCase.php`. Drivers that build their client inside the method that uses it or use cURL are pointed at the stub HTTP server of `tests/Support/StubServer.php` instead.

- **Offer what a gateway can do beyond purchase, pay and verify as a feature** - A driver has no public methods besides those of `DriverInterface` and of the [optional feature](README.md#optional-features) contracts it implements, which `tests/Drivers/DriverFeaturesTest.php` checks. Keep the helpers of a driver `protected` or `private`. If a gateway can do something that no feature covers yet, propose a new feature in an issue first.

- **Fail with the exception of the stage** - `purchase()` and `pay()` throw `PurchaseFailedException`, and `verify()` and the features throw `InvalidPaymentException` or one of its subclasses, also when the gateway can not be reached. Applications catch these, whichever driver they use. Talk to the gateway only in the method that needs it, never in the constructor: a driver is created for every stage.

- **Keep no state between payments** - Long-running processes (RoadRunner, Swoole, FrankenPHP in worker mode, Laravel Octane) handle many requests with the same PHP state. Keep state on the driver or the invoice, never in a static property; read the callback with `$this->getRequest()`, never from `$_GET`, `$_POST` or `$_SESSION`; and leave the settings of the process alone (`set_time_limit()`, `ini_set()`, ...). `tests/LongRunningProcessTest.php` checks it.

- **Leave the uuid of the invoice alone** - It is the id the application gave the invoice. A gateway that only takes a number as the order id gets `numericUuid()` of the abstract driver, which `tests/DriverTest.php` checks.

- **Document any change in behaviour** - Make sure the `README.md` and any other relevant documentation are kept up-to-date.

- **Consider our release cycle** - We try to follow [SemVer v2.0.0](http://semver.org/). Randomly breaking public APIs is not an option.

- **Create feature branches** - Don't ask us to pull from your master branch.

- **One pull request per feature** - If you want to do more than one thing, send multiple pull requests.

- **Send coherent history** - Make sure each individual commit in your pull request is meaningful. If you had to make multiple intermediate commits while developing, please [squash them](http://www.git-scm.com/book/en/v2/Git-Tools-Rewriting-History#Changing-Multiple-Commit-Messages) before submitting.


**Happy coding**!
