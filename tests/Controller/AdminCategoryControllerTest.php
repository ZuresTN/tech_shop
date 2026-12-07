<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Tests\AppWebTestCase;

class AdminCategoryControllerTest extends AppWebTestCase
{
    public function testAdminCanAddEditAndDeleteACategory(): void
    {
        $this->loginAsAdmin();

        $this->client->request('GET', '/admin/categories/ajouter');
        $this->client->submitForm('Enregistrer', ['category[name]' => 'Écrans', 'category[description]' => 'Moniteurs']);
        self::assertResponseRedirects('/admin/categories');

        $category = $this->entityManager->getRepository(Category::class)->findOneBy(['name' => 'Écrans']);
        self::assertNotNull($category);

        $this->client->request('GET', '/admin/categories/'.$category->getId().'/modifier');
        $this->client->submitForm('Enregistrer', ['category[name]' => 'Moniteurs']);
        self::assertResponseRedirects('/admin/categories');

        $this->client->followRedirect();
        self::assertSelectorTextContains('tbody', 'Moniteurs');

        $this->client->submitForm('Supprimer');
        self::assertResponseRedirects('/admin/categories');
        self::assertSame(0, $this->entityManager->getRepository(Category::class)->count());
    }

    public function testDuplicateCategoryNameIsRejected(): void
    {
        $this->createCategory('Claviers');
        $this->loginAsAdmin();

        $this->client->request('GET', '/admin/categories/ajouter');
        $this->client->submitForm('Enregistrer', ['category[name]' => 'Claviers']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(1, $this->entityManager->getRepository(Category::class)->count());
    }

    public function testCategoryWithProductsCannotBeDeleted(): void
    {
        $category = $this->createCategory('Souris');
        $product = (new Product())
            ->setName('Souris M185')
            ->setDescription('Souris sans fil')
            ->setPrice('35.900')
            ->setStock(3)
            ->setCategory($category);
        $this->entityManager->persist($product);
        $this->entityManager->flush();
        $this->loginAsAdmin();

        $this->client->request('GET', '/admin/categories');
        $this->client->submitForm('Supprimer');
        $this->client->followRedirect();

        self::assertSelectorTextContains('.alert-danger', 'contient des produits');
        self::assertSame(1, $this->entityManager->getRepository(Category::class)->count());
    }

    public function testCategoriesAreForbiddenForClients(): void
    {
        $categoryId = $this->createCategory('Casques')->getId();
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/admin/categories');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/admin/categories/'.$categoryId.'/supprimer');
        self::assertResponseStatusCodeSame(403);
        self::assertSame(1, $this->entityManager->getRepository(Category::class)->count());
    }

    private function createCategory(string $name): Category
    {
        $category = (new Category())->setName($name);
        $this->entityManager->persist($category);
        $this->entityManager->flush();

        return $category;
    }
}
