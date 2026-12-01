<?php

/**
 * @license LGPLv3, http://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2026
 */


namespace Aimeos\Admin\Subscription;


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


	public function testGetSubscription()
	{
		$id = $this->subscriptionId();
		$result = $this->execute( 'query { getSubscription(id: "' . $id . '") { id } }' );

		$this->assertEquals( $id, $result['data']['getSubscription']['id'] ?? null );
	}


	public function testInheritedParentSubscriptions()
	{
		$id = $this->subscriptionId();
		$this->setChildLocale();

		// subscriptions are only inherited from parent sites if configured
		$this->context->config()->set( 'mshop/subscription/manager/sitemode', \Aimeos\MShop\Locale\Manager\Base::SITE_ALL );

		$result = $this->execute( 'query { getSubscription(id: "' . $id . '") { id } }' );

		$this->assertNull( $result['data']['getSubscription'] ?? null );
		$this->assertNotEmpty( $result['errors'] ?? [] );

		$filter = json_encode( json_encode( ['==' => ['subscription.id' => $id]] ) );
		$result = $this->execute( 'query { searchSubscriptions(filter: ' . $filter . ') { id } }' );

		$this->assertSame( [], $result['data']['searchSubscriptions'] ?? null );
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


	protected function subscriptionId() : string
	{
		$manager = \Aimeos\MShop::create( $this->context, 'subscription' );
		$filter = $manager->filter()->add( 'subscription.editor', '==', 'core' )->slice( 0, 1 );

		return $manager->search( $filter )->first( new \RuntimeException( 'No subscription found' ) )->getId();
	}
}
