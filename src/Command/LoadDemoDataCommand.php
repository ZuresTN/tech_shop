<?php

namespace App\Command;

use App\Entity\Address;
use App\Entity\Category;
use App\Entity\CustomerOrder;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use App\Enum\OrderStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:load-demo-data', description: 'Ajoute un jeu de données de démonstration dans une base vide.')]
class LoadDemoDataCommand extends Command
{
    private const CATALOG = [
        'Claviers' => [
            ['Clavier mécanique K70', 'Clavier mécanique rétroéclairé, switches rouges, disposition AZERTY.', '189.000', 12],
            ['Clavier sans fil Slim', 'Clavier compact Bluetooth, autonomie de 6 mois.', '79.500', 25],
        ],
        'Souris' => [
            ['Souris gaming G502', 'Capteur 25 000 DPI, 11 boutons programmables.', '145.000', 18],
            ['Souris sans fil M185', 'Souris optique sans fil, récepteur USB.', '35.900', 40],
        ],
        'Casques' => [
            ['Casque H390', 'Casque USB avec micro antibruit.', '119.000', 9],
            ['Casque gaming Cloud II', 'Son surround 7.1, micro détachable.', '259.000', 6],
        ],
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->entityManager->getRepository(Category::class)->count() > 0
            || $this->entityManager->getRepository(CustomerOrder::class)->count() > 0) {
            $io->error('La base contient déjà des catégories ou des commandes : aucune donnée ajoutée.');

            return Command::FAILURE;
        }

        $products = [];
        foreach (self::CATALOG as $categoryName => $items) {
            $category = (new Category())->setName($categoryName);
            $this->entityManager->persist($category);

            foreach ($items as [$name, $description, $price, $stock]) {
                $product = (new Product())
                    ->setName($name)
                    ->setDescription($description)
                    ->setPrice($price)
                    ->setStock($stock)
                    ->setCategory($category);
                $this->entityManager->persist($product);
                $products[] = $product;
            }
        }

        $client = (new User())
            ->setEmail('client.demo@techstore.tn')
            ->setFirstName('Client')
            ->setLastName('Démo');
        // Mot de passe aléatoire jamais affiché : ce compte sert uniquement à porter les commandes de démonstration.
        $client->setPassword($this->passwordHasher->hashPassword($client, bin2hex(random_bytes(24))));
        $this->entityManager->persist($client);

        $address = (new Address())
            ->setUser($client)
            ->setRecipientName('Client Démo')
            ->setStreet('12 rue de la République')
            ->setCity('Tunis')
            ->setPostalCode('1001')
            ->setPhone('71000000');
        $this->entityManager->persist($address);

        $orders = [
            [OrderStatus::Pending, [[$products[0], 1], [$products[3], 2]]],
            [OrderStatus::Confirmed, [[$products[2], 1]]],
            [OrderStatus::Delivered, [[$products[4], 1], [$products[1], 1]]],
        ];

        foreach ($orders as $index => [$status, $lines]) {
            $order = (new CustomerOrder())
                ->setReference(sprintf('CMD-DEMO-%03d', $index + 1))
                ->setUser($client)
                ->setStatus($status)
                ->setShippingAddress($address);

            $totalMillimes = 0;
            foreach ($lines as [$product, $quantity]) {
                $order->addItem((new OrderItem())->setProduct($product)->setQuantity($quantity));
                $product->setStock($product->getStock() - $quantity);
                $totalMillimes += (int) round((float) $product->getPrice() * 1000) * $quantity;
            }

            $total = number_format($totalMillimes / 1000, 3, '.', '');
            $order->setSubtotal($total)->setTotal($total);
            $this->entityManager->persist($order);
        }

        $this->entityManager->flush();
        $io->success('Données de démonstration ajoutées : 3 catégories, 6 produits, 1 client et 3 commandes.');

        return Command::SUCCESS;
    }
}
