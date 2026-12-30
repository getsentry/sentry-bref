# Changelog
## 1.1.0

- Bump actions/create-github-app-token from 3.4.0 to 3.5.0 by @dependabot in [#43](https://github.com/getsentry/sentry-bref/pull/43)
- Bump getsentry/craft from 3.21.0 to 3.23.0 by @dependabot in [#42](https://github.com/getsentry/sentry-bref/pull/42)
- Trace Laravel's SQS queues and S3 disk clients automatically by @mnapoli in [#31](https://github.com/getsentry/sentry-bref/pull/31)
- Stop reporting the restarts of the PHP process as transactions by @mnapoli in [#41](https://github.com/getsentry/sentry-bref/pull/41)
- Fix reporting errors in Symfony event handlers by @mnapoli in [#24](https://github.com/getsentry/sentry-bref/pull/24)
- Bump shivammathur/setup-php from 2.40.0 to 2.41.0 by @dependabot in [#40](https://github.com/getsentry/sentry-bref/pull/40)
- Bump getsentry/craft from 3.17.0 to 3.21.0 by @dependabot in [#39](https://github.com/getsentry/sentry-bref/pull/39)
- Bump getsentry/craft from 3.15.0 to 3.17.0 by @dependabot in [#38](https://github.com/getsentry/sentry-bref/pull/38)
- Support Bref v4 by @mnapoli in [#35](https://github.com/getsentry/sentry-bref/pull/35)
- Fix PHPStan: remove baseline entries that no longer match by @mnapoli in [#36](https://github.com/getsentry/sentry-bref/pull/36)
- Bump getsentry/craft from 3.14.1 to 3.15.0 by @dependabot in [#34](https://github.com/getsentry/sentry-bref/pull/34)
- Report Bref as the SDK of the events by @mnapoli in [#33](https://github.com/getsentry/sentry-bref/pull/33)
- Bump getsentry/craft from 3.13.0 to 3.14.1 by @dependabot in [#32](https://github.com/getsentry/sentry-bref/pull/32)
- Ignore presigned requests in the AWS SDK tracing by @mnapoli in [#30](https://github.com/getsentry/sentry-bref/pull/30)
- Report the errors that fail the invocation as unhandled by @mnapoli in [#29](https://github.com/getsentry/sentry-bref/pull/29)
- Finish AWS SDK spans on synchronous failures by @pcbeingused33 in [#28](https://github.com/getsentry/sentry-bref/pull/28)
- Bump getsentry/craft from 3.12.0 to 3.13.0 by @dependabot in [#27](https://github.com/getsentry/sentry-bref/pull/27)
- Bump actions/create-github-app-token from 3.3.0 to 3.4.0 by @dependabot in [#26](https://github.com/getsentry/sentry-bref/pull/26)
- Support Symfony 5.4 by @mnapoli in [#25](https://github.com/getsentry/sentry-bref/pull/25)

## 1.0.0

### Documentation 📚

- Point Sentry Conventions links to conventions.sentry.dev by @cleptric and @claude in [#18](https://github.com/getsentry/sentry-bref/pull/18)

### Other

- Mark the framework glue classes as internal by @mnapoli in [#22](https://github.com/getsentry/sentry-bref/pull/22)
- Bump getsentry/craft from 3.11.1 to 3.12.0 by @dependabot in [#20](https://github.com/getsentry/sentry-bref/pull/20)
- Fix PHPStan with phpstan/phpstan 2.3.6 by @mnapoli in [#21](https://github.com/getsentry/sentry-bref/pull/21)
- Bump getsentry/craft from 3.9.0 to 3.11.1 by @dependabot in [#19](https://github.com/getsentry/sentry-bref/pull/19)
- Report the errors outside of PHP-FPM with Symfony by @mnapoli in [#17](https://github.com/getsentry/sentry-bref/pull/17)
- Bump getsentry/craft from 3.4.1 to 3.9.0 and update config by @BYK with @sentry-junior in [#16](https://github.com/getsentry/sentry-bref/pull/16)
- Add the Lambda context to the events of PHP-FPM requests and console commands by @mnapoli in [#14](https://github.com/getsentry/sentry-bref/pull/14)
- Add the Lambda context of the current invocation to events, whatever the scope by @mnapoli in [#13](https://github.com/getsentry/sentry-bref/pull/13)
- Isolate the scope of each invocation and flush at the end by @mnapoli in [#12](https://github.com/getsentry/sentry-bref/pull/12)
- Remove spaces from the AWS service name in span descriptions by @mnapoli in [#11](https://github.com/getsentry/sentry-bref/pull/11)

## 0.1.0

### New Features ✨

- (ci) Run CI on release branches by @Litarnus in [#10](https://github.com/getsentry/sentry-bref/pull/10)

### Documentation 📚

- Update Sentry logo in README with dark mode support by @sentry-junior in [#9](https://github.com/getsentry/sentry-bref/pull/9)

### Other

- Bump getsentry/craft from 2.31.2 to 3.0.0 by @dependabot in [#8](https://github.com/getsentry/sentry-bref/pull/8)
- Bump actions/create-github-app-token from 3.2.0 to 3.3.0 by @dependabot in [#7](https://github.com/getsentry/sentry-bref/pull/7)
- Release with craft by @mnapoli in [#6](https://github.com/getsentry/sentry-bref/pull/6)
- Add a README by @mnapoli in [#4](https://github.com/getsentry/sentry-bref/pull/4)
- Add a breadcrumb for each AWS SDK call by @mnapoli in [#3](https://github.com/getsentry/sentry-bref/pull/3)
- Set up coding standards and static analysis by @mnapoli in [#2](https://github.com/getsentry/sentry-bref/pull/2)
- Require Bref 3.0.13 by @mnapoli in [#1](https://github.com/getsentry/sentry-bref/pull/1)
- Test without Laravel and Symfony, and with Symfony 6.4 by @mnapoli in [518b22b5](https://github.com/getsentry/sentry-bref/commit/518b22b56b52960831041fc6266f7b3c696b6951)
- Remove the Symfony 4 compatibility code by @mnapoli in [2c300cfb](https://github.com/getsentry/sentry-bref/commit/2c300cfb609f2bec6c2eb40b04cda90f868e32bf)
- Make the Laravel and Symfony dependencies optional by @mnapoli in [ca1c00f4](https://github.com/getsentry/sentry-bref/commit/ca1c00f41d2c0eaaa89a996e9264b0b2c3972625)
- Set the status of the warm restart transaction by @mnapoli in [34a4713f](https://github.com/getsentry/sentry-bref/commit/34a4713f1e7b0ccdfb0d8453edb25294f3c7f614)
- Record whether the invocation includes a cold start by @mnapoli in [a7ab0563](https://github.com/getsentry/sentry-bref/commit/a7ab056381a0a6a106aa5f0e40187ad23250efa3)
- Set the status of the invocation transaction by @mnapoli in [f5e11a8b](https://github.com/getsentry/sentry-bref/commit/f5e11a8b7abe00a1f553f5dc426abcdc2a220370)
- Follow Sentry conventions for the invocation transaction by @mnapoli in [8ae409e1](https://github.com/getsentry/sentry-bref/commit/8ae409e1b6fd280a5b106a2824acbbb4c1100427)
- Keep the first Octane request from being dropped by Sentry by @mnapoli in [e94f8467](https://github.com/getsentry/sentry-bref/commit/e94f84674be33fde7a9a72ab436bbb2b87327427)
- Add the cold start to the transaction of Laravel jobs by @mnapoli in [77644ce0](https://github.com/getsentry/sentry-bref/commit/77644ce097b7de5b98f6914e5722d0262282950f)
- Let sentry-laravel create the transaction of Laravel jobs and Octane requests by @mnapoli in [7ec404f4](https://github.com/getsentry/sentry-bref/commit/7ec404f43c1681231f9f979ced95817892ea6e7b)
- Fix cold starts inflated by proactive initializations by @mnapoli in [e8131873](https://github.com/getsentry/sentry-bref/commit/e813187321e9ee58032e0875f2e713271f741c4d)
- Require Bref 3.0.4 by @mnapoli in [dd1e92cb](https://github.com/getsentry/sentry-bref/commit/dd1e92cb231c3a06496a3b9e764bc6eeb77445da)
- Log internal errors in Bref's log format by @mnapoli in [8d59d88c](https://github.com/getsentry/sentry-bref/commit/8d59d88c4f54f5cc06a1f8de7ef56f85dec50ef7)
- Only subscribe to Bref events in the Bref runtime by @mnapoli in [5cf06be9](https://github.com/getsentry/sentry-bref/commit/5cf06be9476e8e348830468461255991b205a2f7)
- Never let the AWS SDK tracing break the AWS call by @mnapoli in [f97f90fa](https://github.com/getsentry/sentry-bref/commit/f97f90faa47ff5f11f087a602871ae175119bce6)
- Never let the framework middlewares break the request by @mnapoli in [d4396801](https://github.com/getsentry/sentry-bref/commit/d43968010a61f51d374e8b316e35ae0c3f6e11b9)
- Never let the Bref hooks fail the invocation or the runtime by @mnapoli in [4042bd7f](https://github.com/getsentry/sentry-bref/commit/4042bd7fb8748a2b748e162ff1f4e43f49035068)

_Plus 14 more_

