<?php

include('../config/db_connect.php');

if (!$conn) {
    die("Database connect failed");
}

$query = "SELECT * FROM users ORDER BY user_id ASC";
$result = pg_query($conn, $query);

if (!$result) {
    die("Failed to load users.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Users</title>

    <link rel="stylesheet"
          href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

</head>


<body>


<!-- =====================================================
     ADMIN NAVBAR
===================================================== -->

<div style="
    background:#2e7d32;
    padding:12px 15px;
">

    <a href="manage_users.php"
       style="color:white; margin-right:20px; text-decoration:none;">
        Users
    </a>

    <a href="manage_services.php"
       style="color:white; margin-right:20px; text-decoration:none;">
        Services
    </a>

    <a href="manage_bookings.php"
       style="color:white; margin-right:20px; text-decoration:none;">
        Bookings
    </a>

    <a href="expert_validation.php"
       style="color:white; margin-right:20px; text-decoration:none; font-weight:bold;">
        🤖 Expert Validation
    </a>

    <a href="../user/logout.php"
       style="color:white; text-decoration:none;">
        Logout
    </a>

</div>


<!-- =====================================================
     MAIN CONTENT
===================================================== -->

<div class="container mt-5">


    <h2 class="text-center mb-4">
        Manage Users
    </h2>


    <!-- =================================================
         QUICK ACTION BUTTONS
    ================================================== -->

    <div style="margin-bottom:20px;">

        <a href="manage_services.php"
           class="btn btn-success mr-2">

            Manage Services

        </a>


        <a href="view_bookings.php"
           class="btn btn-primary mr-2">

            View Bookings

        </a>


        <a href="expert_validation.php"
           class="btn btn-warning">

            🤖 Expert Validation

        </a>

    </div>


    <!-- =================================================
         USERS TABLE
    ================================================== -->

    <div class="table-responsive">

        <table class="table table-bordered table-striped">

            <thead class="bg-success text-white">

                <tr>

                    <th>User ID</th>

                    <th>Name</th>

                    <th>Email</th>

                    <th>Contact</th>

                    <th>Role</th>

                    <th>Registered On</th>

                    <th>Actions</th>

                </tr>

            </thead>


            <tbody>

                <?php

                if (pg_num_rows($result) > 0) {

                    while ($row = pg_fetch_assoc($result)) {

                ?>

                        <tr>

                            <td>
                                <?php
                                echo htmlspecialchars($row['user_id']);
                                ?>
                            </td>


                            <td>
                                <?php
                                echo htmlspecialchars($row['name']);
                                ?>
                            </td>


                            <td>
                                <?php
                                echo htmlspecialchars($row['email']);
                                ?>
                            </td>


                            <td>
                                <?php
                                echo htmlspecialchars($row['contact']);
                                ?>
                            </td>


                            <td>
                                <?php
                                echo htmlspecialchars($row['role']);
                                ?>
                            </td>


                            <td>
                                <?php
                                echo htmlspecialchars($row['created_at']);
                                ?>
                            </td>


                            <td>

                                <a
                                    href="edit_users.php?id=<?php echo urlencode($row['user_id']); ?>"
                                    class="btn btn-primary btn-sm"
                                >
                                    Edit
                                </a>


                                <a
                                    href="delete_users.php?id=<?php echo urlencode($row['user_id']); ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Are you sure you want to delete this user?');"
                                >
                                    Delete
                                </a>

                            </td>

                        </tr>

                <?php

                    }

                } else {

                ?>

                    <tr>

                        <td colspan="7"
                            class="text-center">

                            No users found.

                        </td>

                    </tr>

                <?php

                }

                ?>

            </tbody>

        </table>

    </div>


</div>


</body>

</html>