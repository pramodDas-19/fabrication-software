<form id="addProductForm" method="post" enctype="multipart/form-data">
<div class="row">

    <div class="col-lg-4 col-sm-6 col-12">
        <div class="form-group">
            <label>Category</label>
           <select name="category" id="category_select" class="form-control select2" required>
  <?php
    $res = $conn->query("SELECT category_name FROM categories ORDER BY category_name ASC");
    while ($row = $res ? $res->fetch_assoc() : null) {
      echo "<option value='{$row['category_name']}'>{$row['category_name']}</option>";
    }
  ?>
</select>

        </div>
    </div>

    <div class="col-lg-4 col-sm-6 col-12">
        <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="product_name" class="form-control" required>
        </div>
    </div>

    <div class="col-lg-4 col-sm-6 col-12">
        <div class="form-group">
            <label>Mode of Calculation</label>
            <select class="select form-control" name="calculation_mode" required>
                <option value="">Choose</option>
                <option>Per Piece</option>
                <option>By Running Foot</option>
                <option>By Running Meter</option>
                <option>By Weight</option>
            </select>
        </div>
    </div>


    <div class="col-lg-6 col-sm-6 col-12">
        <div class="form-group">
            <label>Weight</label>
            <input type="text" name="weight" class="form-control">
        </div>
    </div>
    
    <div class="col-lg-6 col-sm-6 col-12">
      <div class="form-group">
        <label>Size</label>
        <input type="text" name="size" class="form-control">
      </div>
    </div>


    <div class="col-lg-6 col-sm-6 col-12">
        <div class="form-group">
            <label>Rate</label>
            <input type="text" name="rate" class="form-control">
        </div>
    </div>

    <div class="col-lg-12">
        <div class="form-group">
            <label>Product Image</label>
            <div class="image-upload">
                <input type="file" name="product_image" required>
                <div class="image-uploads">
                    <img src="<?= isset($assets_path) ? $assets_path : '../../../public/assets/' ?>img/icons/upload.svg" alt="img">
                    <h4>Drag and drop a file to upload</h4>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="col-lg-12">
    <button type="submit" name="add" class="btn btn-submit me-2">Submit</button>
    <a href="productlist.php" class="btn btn-cancel">Cancel</a>
</div>

</form>
<script>
    $(document).ready(function () {

    $('#productModal').on('shown.bs.modal', function () {

        $('#category_select').select2({
            tags: true,
            placeholder: "Select or type a category",
            allowClear: true,
            width: '100%',
            dropdownParent: $('#productModal')
        });

        $('#category_select').on('select2:open', function () {
            setTimeout(function () {
                $('.select2-container--open .select2-search__field')
                    .attr('placeholder', 'Search & Add Category');
            }, 0);
        });

    });

});

$('#addProductForm').submit(function(e){

    e.preventDefault();

   var formData = new FormData(this);
formData.append('add', '1');

    $.ajax({

        url:'save_product.php',
        type:'POST',
        data:formData,
        processData:false,
        contentType:false,

        success:function(response){

            if(response.status=="success"){

                // Add new product to dropdown
                var option = new Option(
                    response.product_name,
                    response.product_id,
                    true,
                    true
                );

                $('.product-select')
                    .append(option)
                    .trigger('change');

                // Close modal
                $('#productModal').modal('hide');

                // Reset form
                $('#addProductForm')[0].reset();

                alert("Product Added Successfully");

            }else{

                alert(response.message);

            }

        }

    });

});
</script>
