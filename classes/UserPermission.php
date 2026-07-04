<?php
class UserPermission
{
    public $id;
    public $company_id;
    public $user_id;
    public $page_id;
    public $permission_id;
    public $is_granted = 1;
    public $created_at;
    public $created_by;
    public $expires_at;

    private $db;

    public function __construct($id = null)
    {
        $this->db = new Database();
        if ($id) {
            $this->loadById($id);
        }
    }

    private function loadById($id)
    {
        $query = "SELECT id, company_id, user_id, page_id, permission_id, is_granted, created_at, created_by, expires_at 
                  FROM user_permissions WHERE id = ?";
        $result = $this->db->prepareSelect($query, [$id]);

        if ($result && $row = $result->fetch(PDO::FETCH_ASSOC)) {
            foreach ($row as $key => $value) {
                if (property_exists($this, $key)) {
                    $this->$key = $value;
                }
            }
            $this->is_granted = (bool)$this->is_granted;
        }
    }

    public function create()
    {
        if (empty($this->company_id) || empty($this->user_id) || empty($this->page_id) || empty($this->permission_id)) {
            return false;
        }

        if ($this->checkCombinationExists($this->company_id, $this->user_id, $this->page_id, $this->permission_id)) {
            return false;
        }

        $query = "INSERT INTO user_permissions (company_id, user_id, page_id, permission_id, is_granted, created_by, expires_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";

        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->user_id,
            $this->page_id,
            $this->permission_id,
            (int)$this->is_granted,
            $this->created_by ?? ($_SESSION['id'] ?? 1),
            $this->expires_at
        ]);

        if ($success) {
            $this->id = $this->db->getLastInsertId();
        }

        return $success;
    }

    public function update()
    {
        if (!$this->id) return false;

        if ($this->checkCombinationExists($this->company_id, $this->user_id, $this->page_id, $this->permission_id, $this->id)) {
            return false;
        }

        $query = "UPDATE user_permissions 
                  SET user_id = ?, page_id = ?, permission_id = ?, is_granted = ?, expires_at = ?
                  WHERE id = ?";

        return $this->db->prepareExecute($query, [
            $this->user_id,
            $this->page_id,
            $this->permission_id,
            (int)$this->is_granted,
            $this->expires_at,
            $this->id
        ]);
    }

    public function delete()
    {
        if (!$this->id) return false;

        $query = "DELETE FROM user_permissions WHERE id = ?";
        return $this->db->prepareExecute($query, [$this->id]);
    }

    public function all($companyId = null)
    {
        $query = "SELECT 
                     up.id, up.company_id, up.user_id, u.username AS user_name,
                     up.page_id, p.page_name,
                     up.permission_id, perm.permission_name,
                     up.is_granted, up.created_at, up.expires_at
                  FROM user_permissions up
                  JOIN users u ON up.user_id = u.id
                  JOIN pages p ON up.page_id = p.id
                  JOIN permissions perm ON up.permission_id = perm.id";
        
        $params = [];
        if ($companyId) {
            $query .= " WHERE up.company_id = ?";
            $params[] = $companyId;
        }
        
        $query .= " ORDER BY up.created_at DESC";

        $result = $this->db->prepareSelect($query, $params);
        $list = [];

        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $row['is_granted'] = (bool)$row['is_granted'];
            $list[] = $row;
        }

        return $list;
    }

    private function checkCombinationExists($companyId, $user_id, $page_id, $permission_id, $excludeId = null)
    {
        $query = "SELECT id FROM user_permissions 
                  WHERE company_id = ? AND user_id = ? AND page_id = ? AND permission_id = ?";
        $params = [$companyId, $user_id, $page_id, $permission_id];

        if ($excludeId) {
            $query .= " AND id != ?";
            $params[] = $excludeId;
        }

        $result = $this->db->prepareSelect($query, $params);
        return $result && $result->rowCount() > 0;
    }

    public function getAllUsersForSelect($companyId = null)
    {
        $query = "SELECT id, username FROM users WHERE is_active = 1";
        $params = [];
        
        if ($companyId) {
            $query .= " AND company_id = ?";
            $params[] = $companyId;
        }
        
        $query .= " ORDER BY username";

        $result = $this->db->prepareSelect($query, $params);
        $users = [];

        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $users[] = [
                'id' => (int)$row['id'],
                'username' => $row['username']
            ];
        }

        return $users;
    }

    public function getUsersByRole($role_id = null, $companyId = null)
    {
        if (!$role_id) {
            return $this->getAllUsersForSelect($companyId);
        }

        $query = "SELECT id, username 
                  FROM users 
                  WHERE role_id = ? AND is_active = 1";
        $params = [$role_id];
        
        if ($companyId) {
            $query .= " AND company_id = ?";
            $params[] = $companyId;
        }
        
        $query .= " ORDER BY username";

        $result = $this->db->prepareSelect($query, $params);
        $users = [];

        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $users[] = [
                'id' => (int)$row['id'],
                'username' => $row['username']
            ];
        }

        return $users;
    }

    public function getAllPagesForSelect($companyId = null)
    {
        $query = "SELECT p.id, p.page_name 
                  FROM pages p
                  WHERE p.is_active = 1 
                  ORDER BY p.page_category, p.display_order, p.page_name";

        $params = [];
        $result = $this->db->prepareSelect($query, $params);
        $pages = [];

        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $pages[] = [
                'id' => (int)$row['id'],
                'page_name' => $row['page_name']
            ];
        }

        return $pages;
    }

    public function getAllPermissionsForSelect()
    {
        $query = "SELECT id, permission_name 
                  FROM permissions 
                  WHERE is_active = 1
                  ORDER BY permission_name";

        $result = $this->db->prepareSelect($query);
        $permissions = [];

        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $permissions[] = [
                'id' => (int)$row['id'],
                'permission_name' => $row['permission_name']
            ];
        }

        return $permissions;
    }

    public function getUserPermissions($user_id, $companyId = null)
    {
        $effectiveCompanyId = $companyId ?: 1;
        
        $query = "SELECT p.id AS page_id, p.page_name, p.page_category,
                         perm.id AS permission_id, perm.permission_name,
                         IFNULL(up.is_granted, 0) AS is_granted
                  FROM pages p
                  CROSS JOIN permissions perm
                  LEFT JOIN user_permissions up 
                       ON up.page_id = p.id 
                      AND up.permission_id = perm.id 
                      AND up.user_id = ?
                      AND up.company_id = ?
                  WHERE p.is_active = 1
                  ORDER BY p.page_category, p.display_order, p.page_name, perm.id";

        $params = [$user_id, $effectiveCompanyId];

        $result = $this->db->prepareSelect($query, $params);
        $perms = [];

        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $perms[] = [
                'page_id' => (int)$row['page_id'],
                'page_name' => $row['page_name'],
                'page_category' => $row['page_category'] ?: 'General',
                'permission_id' => (int)$row['permission_id'],
                'permission_name' => $row['permission_name'],
                'is_granted' => (bool)$row['is_granted']
            ];
        }

        return $perms;
    }

    /**
     * Batch save user permissions. 
     * First deletes old permissions, then inserts new ones in a single query.
     * 
     * @param int $user_id
     * @param array|string $permissions Array of mappings (page_id, permission_id)
     * @param int|null $companyId
     * @return bool
     */
    public function saveUserPermissions($user_id, $permissions, $companyId = null)
    {
        $insertCompanyId = $companyId ?? ($_SESSION['company_id'] ?? 1);
        $created_by = $_SESSION['id'] ?? 1;

        try {
            $this->db->beginTransaction();

            // Delete existing permissions for this user in this company
            $deleteQuery = "DELETE FROM user_permissions WHERE user_id = ? AND company_id = ?";
            $this->db->prepareExecute($deleteQuery, [$user_id, $insertCompanyId]);

            if (empty($permissions)) {
                $this->db->commit();
                return true;
            }

            // Handle input
            if (is_string($permissions)) {
                $permissions = json_decode($permissions, true);
            }

            if (!is_array($permissions) || empty($permissions)) {
                $this->db->commit();
                return true;
            }

            // Build batch insert query
            $values = [];
            $placeholders = [];
            foreach ($permissions as $p) {
                if (empty($p['page_id']) || empty($p['permission_id'])) continue;
                $placeholders[] = "(?, ?, ?, ?, 1, ?)";
                array_push($values, $insertCompanyId, $user_id, $p['page_id'], $p['permission_id'], $created_by);
            }

            if (empty($placeholders)) {
                $this->db->commit();
                return true;
            }

            $query = "INSERT INTO user_permissions (company_id, user_id, page_id, permission_id, is_granted, created_by) 
                      VALUES " . implode(", ", $placeholders);

            $success = $this->db->prepareExecute($query, $values);
            
            if ($success) {
                $this->db->commit();
            } else {
                $this->db->rollBack();
            }

            return $success;
        } catch (Exception $e) {
            if ($this->db->pdo->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Error saving user permissions: " . $e->getMessage());
            return false;
        }
    }

    public function getAllPagesWithPermissions($companyId = null)
    {
        $query = "SELECT 
                     p.id AS page_id, p.page_name, p.page_category,
                     GROUP_CONCAT(CONCAT(perm.id, ':', perm.permission_name) SEPARATOR '|') AS permissions
                  FROM pages p
                  CROSS JOIN permissions perm
                  WHERE p.is_active = 1
                  GROUP BY p.id, p.page_name, p.page_category
                  ORDER BY p.page_category, p.display_order, p.page_name";

        $result = $this->db->prepareSelect($query);
        $pages = [];

        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {

            $perms = [];
            if ($row['permissions']) {
                foreach (explode('|', $row['permissions']) as $pair) {
                    $parts = explode(':', $pair);
                    $id = $parts[0];
                    $name = $parts[1];
                    $perms[] = ['id' => (int)$id, 'name' => $name];
                }
            }

            $pages[] = [
                'id' => (int)$row['page_id'],
                'name' => $row['page_name'],
                'category' => $row['page_category'] ?: 'General',
                'permissions' => $perms
            ];
        }

        return $pages;
    }

    public function getData()
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'user_id' => $this->user_id,
            'page_id' => $this->page_id,
            'permission_id' => $this->permission_id,
            'is_granted' => $this->is_granted,
            'created_at' => $this->created_at,
            'expires_at' => $this->expires_at
        ];
    }
    
    private static $permissionCache = [];
    private static $currentPageRouteCache = null;

    public static function hasPermission($userId, $permissionName, $pageRoute = null, $companyId = null)
    {
        $cacheKey = "{$userId}_{$permissionName}_" . ($pageRoute ?? 'any') . "_" . ($companyId ?? 'default');
        if (isset(self::$permissionCache[$cacheKey])) {
            return self::$permissionCache[$cacheKey];
        }

        $up = new self();
        
        $pageId = null;
        if ($pageRoute) {
            $query = "SELECT id FROM pages WHERE page_route = ? AND is_active = 1 LIMIT 1";
            $result = $up->db->prepareSelect($query, [$pageRoute]);
            if ($result && $row = $result->fetch(PDO::FETCH_ASSOC)) {
                $pageId = $row['id'];
            } else {
                return self::$permissionCache[$cacheKey] = false;
            }
        }
        
        $query = "SELECT id FROM permissions WHERE permission_name = ? LIMIT 1";
        $result = $up->db->prepareSelect($query, [$permissionName]);
        if (!$result || !$row = $result->fetch(PDO::FETCH_ASSOC)) {
            return self::$permissionCache[$cacheKey] = false;
        }
        $permissionId = $row['id'];
        
        $baseQuery = "SELECT is_granted FROM user_permissions WHERE user_id = ? AND permission_id = ?";
        $params = [$userId, $permissionId];
        
        if ($pageId) {
            $baseQuery .= " AND page_id = ?";
            $params[] = $pageId;
        }
        
        if ($companyId) {
            $baseQuery .= " AND company_id = ?";
            $params[] = $companyId;
        }
        
        $baseQuery .= " LIMIT 1";
        
        $result = $up->db->prepareSelect($baseQuery, $params);
        $isGranted = false;
        if ($result && $row = $result->fetch(PDO::FETCH_ASSOC)) {
            $isGranted = (bool)$row['is_granted'];
        }
        
        return self::$permissionCache[$cacheKey] = $isGranted;
    }
    
    public static function getCurrentPageRoute()
    {
        if (self::$currentPageRouteCache !== null) {
            return self::$currentPageRouteCache;
        }

        // Get the current script path or request URI
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        
        // Find the 'views/' part in the path to normalize
        $normalizedPath = '';
        if (preg_match('#views/.*$#', $scriptName, $matches)) {
            $normalizedPath = $matches[0];
        } else {
            $path = parse_url($requestUri, PHP_URL_PATH);
            if (preg_match('#views/.*$#', $path, $matches)) {
                $normalizedPath = $matches[0];
            }
        }

        // Fallback for AJAX calls to check the referer URL
        if (!$normalizedPath && !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            if (isset($_SERVER['HTTP_REFERER'])) {
                $refererPath = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH);
                if (preg_match('#views/.*$#', $refererPath, $matches)) {
                    $normalizedPath = $matches[0];
                }
            }
        }

        if (!$normalizedPath) {
            return self::$currentPageRouteCache = '/unknown';
        }

        // Search the database for the matching route
        try {
            $instance = new self();
            // Order by length descending to match the most specific (longest) route first
            $query = "SELECT page_route FROM pages WHERE is_active = 1 ORDER BY LENGTH(page_route) DESC";
            $result = $instance->db->prepareSelect($query);
            
            if ($result) {
                while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                    $route = $row['page_route'];
                    $compareRoute = ltrim($route, '/');
                    if ($compareRoute && strpos($normalizedPath, $compareRoute) === 0) {
                        return self::$currentPageRouteCache = $route;
                    }
                }
            }
        } catch (Exception $e) {
            // Fallback to old directory-based logic if DB fails
            $pathParts = explode('/', trim($normalizedPath, '/'));
            $viewsIndex = array_search('views', $pathParts);
            if ($viewsIndex !== false && isset($pathParts[$viewsIndex + 1])) {
                return self::$currentPageRouteCache = 'views/' . $pathParts[$viewsIndex + 1] . '/';
            }
        }

        return self::$currentPageRouteCache = '/unknown';
    }
    
    public static function checkPagePermission($userId, $permissionName, $companyId = null)
    {
        $currentRoute = self::getCurrentPageRoute();
        return self::hasPermission($userId, $permissionName, $currentRoute, $companyId);
    }

    /**
     * Get all pages where the user has 'View' permission for a specific company.
     * Returns an array of page IDs the user can see.
     * 
     * @param int $userId
     * @param int $companyId
     * @return array Array of page IDs
     */
    public static function getUserViewPermissions($userId, $companyId)
    {
        $instance = new self();
        $query = "SELECT up.page_id 
                  FROM user_permissions up
                  JOIN permissions perm ON up.permission_id = perm.id
                  WHERE up.user_id = ? 
                  AND up.company_id = ? 
                  AND perm.permission_name = 'View'
                  AND up.is_granted = 1";
        
        $stmt = $instance->db->prepareSelect($query, [$userId, $companyId]);
        if (!$stmt) return [];
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
?>
