<?php

/**
 * \AppserverIo\WebServer\ConnectionHandlers\HttpConnectionHandlerTest
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is available through the world-wide-web at this URL:
 * http://opensource.org/licenses/osl-3.0.php
 *
 * PHP version 8
 *
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io/webserver
 * @link      http://www.appserver.io/
 */

namespace AppserverIo\WebServer\ConnectionHandlers;

use AppserverIo\Http\HttpRequestParserInterface;
use AppserverIo\Http\HttpResponse;
use AppserverIo\Psr\Socket\SocketInterface;

/**
 * Tests how the connection handler sends a response.
 *
 * @license   http://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 * @link      https://github.com/appserver-io/webserver
 * @link      http://www.appserver.io/
 */
class HttpConnectionHandlerTest extends \PHPUnit\Framework\TestCase
{

    /**
     * Sends a response with a body of three parts to the passed connection.
     *
     * @param \AppserverIo\Psr\Socket\SocketInterface $connection The connection
     *
     * @return void
     */
    protected function send(SocketInterface $connection)
    {
        $response = new HttpResponse();
        $response->init();
        $response->appendBodyStream(str_repeat('x', 3 * 4096));

        $parser = $this->createMock(HttpRequestParserInterface::class);
        $parser->method('getResponse')->willReturn($response);

        $handler = $this->getMockBuilder(HttpConnectionHandler::class)
            ->onlyMethods(array('getParser', 'getConnection'))
            ->getMock();
        $handler->method('getParser')->willReturn($parser);
        $handler->method('getConnection')->willReturn($connection);
        $handler->sendResponse();
    }

    /**
     * Tests that the headers and the complete body are sent.
     *
     * @return void
     */
    public function testSendResponse()
    {
        $connection = $this->createMock(SocketInterface::class);
        $connection->expects($this->exactly(4))->method('write')->willReturnCallback('strlen');
        $this->send($connection);
    }

    /**
     * Tests that nothing more is sent as soon as the client has closed the connection.
     *
     * @return void
     */
    public function testSendResponseStopsIfTheClientIsGone()
    {
        $connection = $this->createMock(SocketInterface::class);
        $connection->expects($this->exactly(2))->method('write')->willReturnOnConsecutiveCalls(100, false);
        $this->send($connection);
    }

    /**
     * Tests that a write of nothing stops the body too, that is what a closed TLS connection reports.
     *
     * @return void
     */
    public function testSendResponseStopsIfNothingCanBeWritten()
    {
        $connection = $this->createMock(SocketInterface::class);
        $connection->expects($this->exactly(2))->method('write')->willReturnOnConsecutiveCalls(100, 0);
        $this->send($connection);
    }

    /**
     * Tests that the body is not read, if already the headers can not be written.
     *
     * @return void
     */
    public function testSendResponseStopsIfTheHeadersCanNotBeWritten()
    {
        $connection = $this->createMock(SocketInterface::class);
        $connection->expects($this->once())->method('write')->willReturn(0);
        $this->send($connection);
    }
}
