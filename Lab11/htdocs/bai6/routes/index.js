var express = require("express");
var router = express.Router();

const mongoose = require("mongoose")
mongoose.connect("mongodb://127.0.0.1:27017/webnhom4");

const userSchema = new mongoose.Schema({
  name: String,
  age: Number
})
// tao model
const user = mongoose.model("user", userSchema)

/* Bai 6: GET home page - hien thi danh sach */
router.get("/", function (req, res, next) {
  const findUser = async () => {
    const userFind = await user.find();
    res.render("index", { ds: userFind });
  }
  findUser();
});

module.exports = router;