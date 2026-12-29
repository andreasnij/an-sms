# AnSms - A PHP SMS library

[![Version](http://img.shields.io/packagist/v/andreasnij/an-sms.svg?style=flat-square)](https://packagist.org/packages/andreasnij/an-sms)

An extendable library for sending and receiving SMS messages. 

## Supported SMS gateways

|                                                   | Send SMS | Delivery reports | Receive SMS | Premium SMS |
|---------------------------------------------------|:--------:|:----------------:|:-----------:|:-----------:|
| [46elks](https://46elks.com/)                     |    ✔     |       ✔          |      ✔      |             |
| [Cellsynt](https://www.cellsynt.com)              |    ✔     |       ✔          |      ✔      |      ✔      |
| [Vonage (formerly Nexmo)](https://www.vonage.com) |    ✔     |       ✔          |      ✔      |             |
| [Twilio](https://www.twilio.com)                  |    ✔     |       ✔          |      ✔      |             |
| [Telenor SMS Pro](https://www.smspro.se/)         |    ✔     |       ✔          |             |             |


You can add and use your own gateway. This library enables easy switching between different gateways.


## Installation
Add the package as a requirement to your `composer.json`:
```bash
$ composer require andreasnij/an-sms
```


If you want to use the **46elks**, **Cellsynt** or **Telenor SMS Pro** gateway you also you need
implementations of PSR-7: HTTP message interfaces, PSR-17: HTTP Factories and
PSR-18: HTTP Client. A popular package for this is Guzzle. You can install it with:

```bash
$ composer require guzzlehttp/guzzle:^7.0 guzzlehttp/psr7:^2.0
```

You may choose to use any other implementations of the PSR interfaces though.


If you want to use the **Twilio** gateway you also need to install the Twilio SDK:

```bash
$ composer require twilio/sdk
```

If you want to use the **Vonage** gateway you also need to install the Vonage client:

```bash
$ composer require vonage/client-core
```

## Usage
```php
use AnSms\{
    SmsTransceiver,
    Message\Message,
    Message\PremiumMessage,
    Gateway\CellsyntGateway
};

$gateway = new CellsyntGateway('username', 'password');
$smsTransceiver = new SmsTransceiver($gateway);

// Send SMS
$message = Message::create('46700000000', 'Hello world!');
$smsTransceiver->sendMessage($message);

// Receive SMS
$receivedMessage = $smsTransceiver->receiveMessage($_GET);

// Receive SMS delivery report
$deliveryReport = $smsTransceiver->receiveDeliveryReport($_GET);

// Send Premium SMS
$premiumMessage = PremiumMessage::createFromIncomingMessage(
    'Thanks for your payment!', 
    5, 
    $receivedMessage
);
$smsTransceiver->sendMessage($premiumMessage);
```

### Sending with fallback gateways

Pass configured gateways to `ChainGateway` in the order you want to try them.

```php
use AnSms\Gateway\ChainGateway;
use AnSms\Gateway\CellsyntGateway;
use AnSms\Gateway\FortySixElksGateway;
use AnSms\Message\Message;
use AnSms\SmsTransceiver;

$primary = new CellsyntGateway($username, $password);
$fallback = new FortySixElksGateway($apiUsername, $apiPassword);
$sender = new SmsTransceiver(new ChainGateway($primary, $fallback));
$sender->sendMessage(Message::create('46700000000', 'Hello world!', 'Example'));
```

Each message starts with the first gateway. Only an `AnSms\Exception\SendException`
triggers a switch to the next gateway. If all gateways fail, the last exception
is rethrown and any remaining messages in the batch are left unsent.

Fallback happens during submission. A later delivery failure does not trigger a
retry. A gateway may have accepted a message before timing out, so a retry can
cause duplicate delivery. Use the originating gateway directly for incoming
messages, delivery reports and premium SMS tied to a provider session.

## Upgrading

Please see [UPGRADING](UPGRADING.md) for details.

## Author
Andreas Nilsson (<https://github.com/andreasnij>)

## License
This software is licensed under the MIT license - see the [LICENSE](LICENSE.md) file for details.
