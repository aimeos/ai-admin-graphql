<?php

/**
 * @license LGPLv3, http://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2026
 */


namespace Aimeos\Admin\Order;


class StandardTest extends \PHPUnit\Framework\TestCase
{
	private $context;


	protected function setUp() : void
	{
		\Aimeos\MShop::cache( true );
		$this->context = \TestHelper::context();
		$this->context->config()->set( 'admin/graphql/debug', true );
		$this->context->setView( \TestHelper::view( 'unittest', $this->context->config() ) );
	}


	protected function tearDown() : void
	{
		\Aimeos\MShop::cache( false );
	}


	public function testInheritedParentOrders()
	{
		$manager = \Aimeos\MShop::create( $this->context, 'order' );
		$product = \Aimeos\MShop::create( $this->context, 'order/product' )->create()->setProductCode( 'CNC' )->setQuantity( 1 );
		$order = $manager->save( $manager->create()->off()->addProduct( $product ) );

		try
		{
			$this->setChildLocale();

			$result = $this->execute( 'query { getOrder(id: "' . $order->getId() . '") { id } }' );

			$this->assertNull( $result['data']['getOrder'] ?? null );
			$this->assertNotEmpty( $result['errors'] ?? [] );

			$filter = json_encode( json_encode( ['==' => ['order.id' => $order->getId()]] ) );
			$result = $this->execute( 'query { searchOrders(filter: ' . $filter . ') { id } }' );

			$this->assertSame( [], $result['data']['searchOrders'] ?? null );
		}
		finally
		{
			\Aimeos\MShop::create( \TestHelper::context(), 'order' )->delete( $order->getId() );
		}
	}


	protected function execute( string $query ) : array
	{
		$request = new \Nyholm\Psr7\ServerRequest( 'POST', 'localhost', [], json_encode( ['query' => $query] ) );
		$response = \Aimeos\Admin\Graphql::execute( $this->context, $request );

		return json_decode( (string) $response->getBody(), true );
	}


	/**
	 * Uses a child site of "unittest" which inherits the items of its parent site like in marketplaces
	 */
	protected function setChildLocale() : void
	{
		$locale = $this->context->locale();
		$siteid = $locale->getSiteId() . '99.';
		$sites = [
			\Aimeos\MShop\Locale\Manager\Base::SITE_ONE => $siteid,
			\Aimeos\MShop\Locale\Manager\Base::SITE_PATH => [$locale->getSiteId(), $siteid],
			\Aimeos\MShop\Locale\Manager\Base::SITE_SUBTREE => $siteid,
		];

		$values = ['locale.siteid' => $siteid] + $locale->toArray( true );
		$this->context->setLocale( new \Aimeos\MShop\Locale\Item\Standard( $values, $locale->getSiteItem(), $sites ) );
	}
}
