<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];
?>


<div class="sidebar" id="sidebar">
  <div class="sidebar-inner slimscroll">
    <div id="sidebar-menu" class="sidebar-menu">
      <ul>

        <!-- Common to All Roles -->
        <li class="active">
          <a href="index.php">
            <img src="../../public/assets/img/icons/dashboard.svg" alt="img">
            <span>Dashboard</span>
          </a>
        </li>

        <!-- Admin Only -->
        <?php if ($role === 'admin') { ?>
        <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/product.svg"><span>Purchase Invoices</span><span class="menu-arrow"></span></a>
          <ul>
            <li><a href="addinventory.php">Add Invoices</a></li>
            <li><a href="inventory.php">All Invoices</a></li>
            
          </ul>
        </li>
        
        <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/product.svg"><span> Stock details</span><span class="menu-arrow"></span></a>
          <ul>
            <li><a href="addstock.php">Add Stock</a></li>
            <li><a href="categorylist.php">All Stock</a></li>
            <!--<li><a href="addcategory.php">Add Category</a></li>-->
          </ul>
        </li>
        <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/product.svg"><span> Products</span><span class="menu-arrow"></span></a>
          <ul>
            <li><a href="addcategorydetails.php">Add Product</a></li>
            <li><a href="productlist.php">Product List</a></li>
            <!--<li><a href="addcategory.php">Add Category</a></li>-->
          </ul>
        </li>
         <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/users1.svg"><span> Users</span><span class="menu-arrow"></span></a>
          <ul>
             <li><a href="adduser.php">Add User</a></li>
            <li><a href="userlists.php">Users List</a></li>
           
          </ul>
        </li>
        <!--<li class="submenu">
          <!--<a href="javascript:void(0);"><img src="../../public/assets/img/icons/settings.svg"><span> Settings</span><span class="menu-arrow"></span></a>
          <!--<ul>
            <!--<li><a href="generalsettings.html">General Settings</a></li>
           <!-- <li><a href="grouppermissions.html">Group Permissions</a></li>
          <!--</ul>
        <!--</li>-->
        <?php } ?>

        <!-- Sales Role -->
        <?php if ($role === 'sales') { ?>
         <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/product.svg"><span> Purchase Invoice</span><span class="menu-arrow"></span></a>
          <ul>
            <li><a href="purchaseinvoice.php">Purchase Invoice</a></li>
            <li><a href="addpurchase.php">Add Purchase Invoice</a></li>
            
          </ul>
        </li>
        <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/quotation1.svg"><span> Quotation</span><span class="menu-arrow"></span></a>
          <ul>
            <li><a href="create_quotation.php">Add Quotation</a></li>
            <li><a href="quotationlist.php">Quotation List</a></li>
          </ul>
        </li>
        <li><a href="followups.php"><img src="../../public/assets/img/icons/time.svg"><span>Follow-Ups</span></a></li>
        <?php } ?>

        <!-- Inventory Manager Role -->
        <?php if ($role === 'purchase_manager') { ?>
        <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/product.svg"><span>Purchase Invoices</span><span class="menu-arrow"></span></a>
          <ul>
            <li><a href="addinventory.php">Add Invoices</a></li>
            <li><a href="inventory.php">All Invoices</a></li>
            
          </ul>
        </li>
        
       <!--  <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/product.svg"><span> Brand</span><span class="menu-arrow"></span></a>
          <ul>
          
            <li><a href="brandlist.html">Brand List</a></li>
            <li><a href="addbrand.html">Add Brand</a></li>
            <li><a href="importproduct.html">Import Products</a></li>
            <li><a href="barcode.html">Print Barcode</a></li>
          </ul>
        </li>-->
     <!-- <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/product.svg"><span> Product</span><span class="menu-arrow"></span></a>
         <ul>
            <li><a href="productlist.php">Product List</a></li>
            <li><a href="addproduct.php">Add Product</a></li>
            <li><a href="addproductexcel.php">Add Products Excel File</a></li>
            
         </ul>
        </li>-->
        
       <!-- <li><a href="inventoryreport.php"><img src="../../public/assets/img/icons/report.svg"><span>Inventory Report</span></a></li>-->
        <?php } ?>

        <!-- Finance Role -->
        <?php if ($role === 'finance') { ?>
        <li class="submenu">
          <a href="javascript:void(0);"><img src="../../public/assets/img/icons/invoice.svg"><span> Invoice</span><span class="menu-arrow"></span></a>
          <ul>
            <li><a href="invoiceapproved.php">Approved Invoices</a></li>
            <li><a href="invoicereport.php">Invoice Report</a></li>
          </ul>
        </li>
        <?php } ?>

        <!-- Logout for all -->
        <li><a href="logout.php"><i data-feather="log-out"></i> <span>Logout</span></a></li>

      </ul>
    </div>
  </div>
</div>
