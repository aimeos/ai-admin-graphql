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


	public function testGetOrder()
	{
		$id = $this->itemId();
		$result = $this->execute( 'query { getOrder(id: "' . $id . '") { id } }' );

		$this->assertEquals( $id, $result['data']['getOrder']['id'] ?? null );
	}


	public function testInheritedParentOrders()
	{
		$id = $this->itemId();
		$this->setChildLocale();
		$result = $this->execute( 'query { getOrder(id: "' . $id . '") { id } }' );

		$this->assertNull( $result['data']['getOrder'] ?? null );
		$this->assertNotEmpty( $result['errors'] ?? [] );

		$filter = json_encode( json_encode( ['==' => ['order.id' => $id]] ) );
		$result = $this->execute( 'query { searchOrders(filter: ' . $filter . ') { id } }' );

		$this->assertSame( [], $result['data']['searchOrders'] ?? null );
	}


	protected function execute( string $query ) : array
	{
		$request = new \Nyholm\Psr7\ServerRequest( 'POST', 'localhost', [], json_encode( ['query' => $query] ) );
		$response = \Aimeos\Admin\Graphql::execute( $this->context, $request );

		return json_decode( (string) $response->getBody(), true );
	}


	protected function itemId() : string
	{
		$manager = \Aimeos\MShop::create( $this->context, 'order' );
		$filter = $manager->filter()->add( 'order.editor', '==', 'core' )->slice( 0, 1 );

		return $manager->search( $filter )->first( new \RuntimeException( 'No order found' ) )->getId();
	}


	/**
	 * Uses a child site of "unittest" which inherits the items of its parent site like in marketplaces
	 */
	protected function setChildLocale()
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
