<?php

namespace App\Controller;

use App\Repository\ItemRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Item;
use App\Repository\UserRepository;

final class ItemController extends AbstractController
{
    public function __construct(private ItemRepository $itemRepository, private UserRepository $userRepository) {}

    #[Route('/api/shop', name: 'app_item_list', methods: ['GET'])]
    public function listItems(): Response
    {
        $listItems = $this->itemRepository->findAll();

        if (!$listItems) {
            return $this->json([
                'status' => 'error',
                'message' => 'No items found',
            ]);
        } else {
            return $this->json([ 
                'status' => 'ok',
                'message' => 'Items listed successfully',
                'result' => $listItems
            ]);
        }

    }

    #[Route('/api/shop/buy/{id}', name: 'app_item_buy', methods: ['POST'])]
    public function buyItem(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $data = json_decode($request->getContent(), true); 

        if (!$data) { 
            return $this->json(["status" => "error", "message" => "Invalid JSON data"]);
        }

        if ($data['achat'] !== true) { 
            return $this->json(["status" => "error", "message" => "Achat refusé"]); 
        }

        $item = $this->itemRepository->findOneBy(['id' => $id]);
        
        if(!$item) {
            return $this->json([
                'status' => 'error',
                'message' => 'Item not found',
            ]);
        }

        $UuidMinecraft = $request->headers->get('Authorization'); 
        if (!$UuidMinecraft) { 
            return $this->json(["status" => "error", "message" => "UuidMinecraft not provided"]); 
        } 

        $UuidMinecraft = substr($UuidMinecraft, 7); // Enleve le prefix 'Bearer '

        $user = $this->userRepository->findOneBy(['UuidMinecraft' => $UuidMinecraft]); 

        if(!$user) {
            return $this->json([
                'status' => 'error',
                'message' => 'User not found',
            ]);
        }

        if($user->getCredits() < $item->getPrix()) {
            return $this->json([
                'status' => 'error',
                'message' => 'Not enough credits',
            ]);
        } else {
            $user->setCredits($user->getCredits() - $item->getPrix());
            $tab = array('nom'=> $item->getNom(), 'description' => $item->getDescription(), 'prix' => $item->getPrix(), 'rarete' => $item->getRarete());
            $user->setInventory(array_merge([$tab], $user->getInventory()));

            $entityManager->persist($user); 
            $entityManager->flush();

            return $this->json([
                'status' => 'ok',
                'message' => 'Item bought successfully',
                'result' => $item
            ]);
        }
    }

    #[Route('/api/inventory', name: 'app_item_inventory', methods: ['GET'])]
    public function inventory(Request $request): Response
    {
        $UuidMinecraft = $request->headers->get('Authorization'); 
        if (!$UuidMinecraft) { 
            return $this->json(["status" => "error", "message" => "UuidMinecraft not provided"]); 
        } 
                
        $UuidMinecraft = substr($UuidMinecraft, 7); // Enleve le prefix 'Bearer '

        $user = $this->userRepository->findOneBy(['UuidMinecraft' => $UuidMinecraft]);
        
        if(!$user) {
            return $this->json([
                'status' => 'error',
                'message' => 'User not found',
            ]);
        }

        $inventory = $user->getInventory();

        return $this->json([
            'status' => 'ok',
            'message' => 'Inventory listed successfully',
            'result' => $inventory
        ]);
    }
}
